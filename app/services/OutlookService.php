<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

class OutlookService {
    private function token(): ?string {
        $s = db()->prepare('SELECT access_token, token_expires_at, refresh_token FROM email_connections WHERE user_id=? AND provider="microsoft"');
        $s->execute([current_user()['id']]);
        $row = $s->fetch();
        if (!$row) return null;
        if (strtotime($row['token_expires_at']) > time() + 120) return $this->decrypt($row['access_token']);
        if (!$row['refresh_token']) return null;
        $response = $this->tokenRequest([
            'client_id'=>env_value('MICROSOFT_CLIENT_ID'),
            'client_secret'=>env_value('MICROSOFT_CLIENT_SECRET'),
            'grant_type'=>'refresh_token',
            'refresh_token'=>$this->decrypt($row['refresh_token']),
            'scope'=>'offline_access User.Read Mail.Read'
        ]);
        if (empty($response['access_token'])) return null;
        $this->saveTokens($response);
        return $response['access_token'];
    }

    private function tokenRequest(array $data): array {
        $tenant=env_value('MICROSOFT_TENANT','common');
        $ch=curl_init("https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token");
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data),CURLOPT_TIMEOUT=>30]);
        $raw=curl_exec($ch); curl_close($ch);
        return json_decode((string)$raw,true) ?: [];
    }

    private function graphGet(string $token, string $url): array {
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json'],CURLOPT_TIMEOUT=>30]);
        $raw=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $curlError=curl_error($ch); curl_close($ch);
        if ($raw===false) throw new RuntimeException('Microsoft connection failed: '.$curlError);
        $data=json_decode((string)$raw,true) ?: [];
        if ($status>=300) throw new RuntimeException($data['error']['message'] ?? 'Microsoft Graph request failed (HTTP '.$status.').');
        return $data;
    }

    private function encrypt(string $value): string {
        $key=hash('sha256',APP_KEY,true); $iv=random_bytes(12); $tag='';
        $cipher=openssl_encrypt($value,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag);
        return base64_encode($iv.$tag.$cipher);
    }
    private function decrypt(string $value): string {
        $raw=base64_decode($value,true); if(!$raw||strlen($raw)<29)return '';
        $key=hash('sha256',APP_KEY,true); $iv=substr($raw,0,12); $tag=substr($raw,12,16);
        return (string)openssl_decrypt(substr($raw,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag);
    }

    public function saveTokens(array $data): void {
        $uid=current_user()['id']; $access=$this->encrypt($data['access_token']);
        $refresh=$this->encrypt($data['refresh_token']??'');
        $expires=date('Y-m-d H:i:s',time()+(int)($data['expires_in']??3600));
        $email='';
        try {
            $profile=$this->graphGet($data['access_token'],'https://graph.microsoft.com/v1.0/me?$select=mail,userPrincipalName');
            $email=$profile['mail']??$profile['userPrincipalName']??'';
        } catch(Throwable $e) {}
        $s=db()->prepare('INSERT INTO email_connections (user_id,provider,access_token,refresh_token,token_expires_at,connected_email) VALUES (?, "microsoft", ?, ?, ?, ?) ON DUPLICATE KEY UPDATE access_token=VALUES(access_token),refresh_token=VALUES(refresh_token),token_expires_at=VALUES(token_expires_at),connected_email=VALUES(connected_email)');
        $s->execute([$uid,$access,$refresh,$expires,$email]);
    }

    public function diagnostics(): array {
        $token=$this->token();
        if(!$token) throw new RuntimeException('Your Outlook connection needs to be renewed.');
        $profile=$this->graphGet($token,'https://graph.microsoft.com/v1.0/me?$select=mail,userPrincipalName');
        $inbox=$this->graphGet($token,'https://graph.microsoft.com/v1.0/me/mailFolders/inbox?$select=displayName,totalItemCount,unreadItemCount');
        $email=$profile['mail']??$profile['userPrincipalName']??'Not provided by Microsoft';
        $s=db()->prepare('UPDATE email_connections SET connected_email=? WHERE user_id=? AND provider="microsoft"');
        $s->execute([$email,current_user()['id']]);
        return ['email'=>$email,'folder'=>$inbox['displayName']??'Inbox','total'=>$inbox['totalItemCount']??null,'unread'=>$inbox['unreadItemCount']??null];
    }

    public function messages(int $limit=25): array {
        $token=$this->token();
        if(!$token) throw new RuntimeException('Your Outlook connection needs to be renewed.');
        $limit=max(1,min($limit,100));
        $query=http_build_query(['$top'=>min($limit,50),'$select'=>'id,subject,from,receivedDateTime,bodyPreview,webLink','$orderby'=>'receivedDateTime desc'],'','&',PHP_QUERY_RFC3986);
        $url='https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages?'.$query;
        $messages=[];
        while($url && count($messages)<$limit) {
            $data=$this->graphGet($token,$url);
            foreach(($data['value']??[]) as $message) {
                $messages[]=$message;
                if(count($messages)>=$limit)break;
            }
            $url=count($messages)<$limit?($data['@odata.nextLink']??''):'';
        }
        return $messages;
    }
}
