<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\{Auth,Csrf,Database,LearningEntry};
use App\Repositories\{LearningRepository,TopicRepository};
use DomainException;
use JsonException;

final class JournalController
{
    private const NUMBERS = ['topic_id','resource_id','actual_minutes','question_count','correct_answers','wrong_answers','blank_answers'];
    private const TEXT = ['studied_on','entry_kind','title','resource','note','teacher','video_title','video_url'];

    private function send(int $status, ?array $data=null, ?string $error=null, ?array $errors=null): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        echo json_encode(['status'=>$error===null ? 'ok' : 'error','data'=>$data,'error'=>$error,'errors'=>$errors],
            JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }

    public function session(): void
    {
        $this->send(200,['user_id'=>(int)Auth::user()['id'],'csrf'=>Csrf::token(),'version'=>1]);
    }

    private static function shape(array $row): array
    {
        $data = array_intersect_key($row,array_flip([...self::TEXT,...self::NUMBERS,'id','revision']));
        foreach ([...self::NUMBERS,'id','revision'] as $field) {
            if (isset($data[$field])) $data[$field]=(int)$data[$field];
        }
        return $data;
    }

    public function index(): void
    {
        $user = (int)Auth::user()['id'];
        $before = filter_var($_GET['before'] ?? PHP_INT_MAX,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$before) {
            $this->send(400,null,'Geçersiz sayfa anahtarı.');
            return;
        }
        $q = Database::connection()->prepare("SELECT * FROM study_records WHERE user_id=? AND entry_kind<>'time'
            AND id<? ORDER BY id DESC LIMIT 21");
        $q->execute([$user,$before]);
        $rows = $q->fetchAll();
        $next = count($rows)>20 ? (int)$rows[19]['id'] : null;
        $this->send(200,['items'=>array_map(self::shape(...),array_slice($rows,0,20)),'before'=>$next]);
    }

    public function show(int $id): void
    {
        $row = (new LearningRepository())->find((int)Auth::user()['id'],$id);
        if (!$row) $this->send(404,null,'Kayıt bulunamadı.');
        else $this->send(200,self::shape($row));
    }

    public function write(?int $id=null): void
    {
        $user = (int)Auth::user()['id'];
        $method = $_SERVER['REQUEST_METHOD'];
        if (strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE'] ?? '')[0]))!=='application/json') {
            $this->send(415,null,'JSON gerekli.');
            return;
        }
        $body = file_get_contents('php://input',false,null,0,16385);
        if (strlen($body)>16384) {
            $this->send(413,null,'İstek çok büyük.');
            return;
        }
        try {
            $payload=json_decode($body,false,4,JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $payload=null;
        }
        if (!is_object($payload)) {
            $this->send(400,null,'JSON nesnesi gerekli.');
            return;
        }
        $raw = (array)$payload;
        $key = $raw['request_key'] ?? null;
        $revision = $raw['revision'] ?? null;
        unset($raw['request_key']);
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D',$key)
            || ($id===null ? array_key_exists('revision',$raw) : (!is_int($revision) || $revision<1))) {
            $this->send(422,null,'İşlem kodu veya kayıt sürümü geçersiz.');
            return;
        }
        ksort($raw);
        $fingerprint = hash('sha256',json_encode([$method,$id,$raw],JSON_THROW_ON_ERROR));
        $q = Database::connection()->prepare('SELECT payload_hash,result_id FROM study_requests WHERE user_id=? AND request_key=?');
        $q->execute([$user,$key]);
        $prior = $q->fetch();
        if ($prior) {
            if ($prior['payload_hash']!==$fingerprint) $this->send(409,null,'İşlem kodu başka bir istek için kullanılmış.');
            else $this->send(200,['id'=>(int)$prior['result_id']]);
            return;
        }
        $repo = new LearningRepository();
        $old = $id===null ? null : $repo->find($user,$id);
        if ($id!==null && !$old) {
            $this->send(404,null,'Kayıt bulunamadı.');
            return;
        }
        unset($raw['revision']);
        try {
            if ($method==='DELETE') {
                if ($raw) {
                    $this->send(422,null,'Silme isteğinde fazladan alan var.');
                    return;
                }
                $repo->remove($user,$id,$revision,$key,$fingerprint);
            } else {
                foreach ($raw as $field=>$value) {
                    $number = in_array($field,self::NUMBERS,true);
                    if ((!$number && !in_array($field,self::TEXT,true)) ||
                        ($value!==null && ($number ? !is_int($value) : !is_string($value)))) {
                        $this->send(422,null,'Geçersiz alan veya veri türü.');
                        return;
                    }
                }
                $options = (new TopicRepository())->labels();
                if ($old && $old['topic_id']) $options[$old['topic_id']] ??= $old['topic_name'];
                [$data,$errors]=LearningEntry::validate(array_map(static fn ($v)=>(string)$v,$raw),$options);
                if ($old && $old['entry_kind']!==$data['entry_kind']) $errors['entry_kind']='Tür değiştirilemez.';
                $data['resource_id']=$raw['resource_id'] ?? null;
                if ($data['resource_id']!==null && $data['resource_id']<1) $errors['resource_id']='Kaynak geçersiz.';
                if ($errors) {
                    $this->send(422,null,'Alanları kontrol et.',$errors);
                    return;
                }
                $id = $repo->save($user,$id,$data,$key,$revision,$fingerprint);
            }
            $this->send(200,['id'=>$id]);
        } catch (DomainException $e) {
            $this->send(409,null,$e->getMessage());
        }
    }
}
