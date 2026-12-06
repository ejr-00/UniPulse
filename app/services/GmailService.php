<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

class GmailService {
    private function encrypt(string $v): string {
        $key=hash('sha256',APP_KEY,true); $iv=random_bytes(12); $tag='';
        $cipher=openssl_encrypt($v,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag);
        return base64_encode($iv.$tag.$cipher);
    }
    private function decrypt(string $v): string {
        $raw=base64_decode($v,true); if(!$raw||strlen($raw)<29)return '';
        return (string)openssl_decrypt(substr($raw,28),'aes-256-gcm',hash('sha256',APP_KEY,true),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16));
    }
    private function tokenRequest(array $data): array {
        $ch=curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data),CURLOPT_TIMEOUT=>30]);
        $raw=curl_exec($ch); curl_close($ch);
        return json_decode((string)$raw,true)?:[];
    }
    private function accessToken(): string {
        $s=db()->prepare('SELECT access_token,refresh_token,token_expires_at FROM email_connections WHERE user_id=? AND provider="google"');
        $s->execute([current_user()['id']]); $row=$s->fetch();
        if(!$row)throw new RuntimeException('Connect your Gmail account first.');
        if(strtotime($row['token_expires_at'])>time()+120)return $this->decrypt($row['access_token']);
        $refresh=$this->decrypt((string)$row['refresh_token']);
        if(!$refresh)throw new RuntimeException('Your Gmail connection needs to be renewed. Disconnect and reconnect Gmail.');
        $data=$this->tokenRequest(['client_id'=>env_value('GOOGLE_CLIENT_ID'),'client_secret'=>env_value('GOOGLE_CLIENT_SECRET'),'grant_type'=>'refresh_token','refresh_token'=>$refresh]);
        if(empty($data['access_token']))throw new RuntimeException('Gmail authorization expired. Please reconnect Gmail.');
        $this->saveTokens($data,$refresh);
        return $data['access_token'];
    }
    private function request(string $token,string $url): array {
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json'],CURLOPT_TIMEOUT=>30]);
        $raw=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch); curl_close($ch);
        if($raw===false)throw new RuntimeException('Gmail connection failed: '.$err);
        $data=json_decode((string)$raw,true)?:[];
        if($status>=300)throw new RuntimeException($data['error']['message']??'Gmail API request failed (HTTP '.$status.').');
        return $data;
    }
    public function saveTokens(array $data,?string $oldRefresh=null): void {
        $uid=current_user()['id']; $access=$this->encrypt($data['access_token']);
        $refreshValue=$data['refresh_token']??$oldRefresh??'';
        $refresh=$refreshValue!==''?$this->encrypt($refreshValue):'';
        $expires=date('Y-m-d H:i:s',time()+(int)($data['expires_in']??3600));
        $email='';
        try{$profile=$this->request($data['access_token'],'https://gmail.googleapis.com/gmail/v1/users/me/profile');$email=$profile['emailAddress']??'';}catch(Throwable $e){}
        $s=db()->prepare('INSERT INTO email_connections (user_id,provider,access_token,refresh_token,token_expires_at,connected_email) VALUES (?, "google", ?, ?, ?, ?) ON DUPLICATE KEY UPDATE access_token=VALUES(access_token),refresh_token=IF(VALUES(refresh_token)="",refresh_token,VALUES(refresh_token)),token_expires_at=VALUES(token_expires_at),connected_email=VALUES(connected_email)');
        $s->execute([$uid,$access,$refresh,$expires,$email]);
    }
    public function diagnostics(): array {
        $token=$this->accessToken();
        $profile=$this->request($token,'https://gmail.googleapis.com/gmail/v1/users/me/profile');
        $labels=$this->request($token,'https://gmail.googleapis.com/gmail/v1/users/me/labels/INBOX');
        $email=$profile['emailAddress']??'Unknown';
        $s=db()->prepare('UPDATE email_connections SET connected_email=? WHERE user_id=? AND provider="google"');
        $s->execute([$email,current_user()['id']]);
        return ['email'=>$email,'folder'=>'INBOX','total'=>$labels['messagesTotal']??0,'unread'=>$labels['messagesUnread']??0];
    }
    public function messages(int $limit=25): array {
        $token=$this->accessToken(); $limit=max(1,min($limit,100));
        $list=$this->request($token,'https://gmail.googleapis.com/gmail/v1/users/me/messages?'.http_build_query(['labelIds'=>'INBOX','maxResults'=>$limit]));
        $out=[];
        foreach(($list['messages']??[]) as $item) {
            $m=$this->request($token,'https://gmail.googleapis.com/gmail/v1/users/me/messages/'.rawurlencode($item['id']).'?format=full');
            $headers=$m['payload']['headers']??[]; $subject=''; $from='';
            foreach($headers as $h){$n=strtolower($h['name']??'');if($n==='subject')$subject=$h['value']??'';if($n==='from')$from=$h['value']??'';}
            $out[]=['id'=>'google:'.$m['id'],'subject'=>$subject,'from'=>['emailAddress'=>['address'=>$from]],'receivedDateTime'=>isset($m['internalDate'])?date('c',(int)($m['internalDate']/1000)):date('c'),'bodyPreview'=>$m['snippet']??'','webLink'=>'https://mail.google.com/mail/u/0/#inbox/'.($m['id']??'')];
        }
        return $out;
    }
}
