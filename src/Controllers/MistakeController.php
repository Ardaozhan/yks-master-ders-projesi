<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Mistake, QuestionImage, Session, View};
use App\Repositories\{ExamRepository, MistakeRepository, TopicRepository};
use DomainException;

final class MistakeController
{
    private int $user;
    private MistakeRepository $repo;

    public function __construct()
    {
        $this->user = (int) Auth::user()['id'];
        $this->repo = new MistakeRepository();
    }

    private static function number(mixed $value): int
    {
        return filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 0;
    }

    private function current(): ?array
    {
        $source = $_SERVER['REQUEST_METHOD']==='POST' ? $_POST : $_GET;
        $item = $this->repo->find($this->user,self::number($source['id'] ?? null));
        if (!$item) View::render('errors/404',[],404);
        return $item;
    }

    public function index(): void
    {
        $query = array_filter($_GET,'is_string');
        $filter = $query['durum'] ?? '';
        if (!isset(Mistake::FILTERS[$filter])) $filter='all';
        $reason = $query['neden'] ?? '';
        if (!isset(Mistake::REASONS[$reason])) $reason='';
        $own = $this->repo->ownTopics($this->user);
        $choice = $query['konu'] ?? '';
        $topic = isset($own[$choice]) ? $choice : self::number($choice);
        $examId = self::number($query['deneme'] ?? 0);
        $exam = $examId ? (new ExamRepository())->find($this->user,$examId) : null;
        if ($examId && !$exam) {
            View::render('errors/404',[],404);
            return;
        }
        $counts = $this->repo->counts($this->user);
        $page = max(1,min(self::number($query['sayfa'] ?? 1),(int)ceil($counts['total']/12)));
        $items = $this->repo->listing($this->user,$filter,$reason,(int)$topic,$examId,$page,$own[$topic] ?? null);
        $more = count($items)>12;
        $items = array_slice($items,0,12);
        $topics = $own + (new TopicRepository())->labels();
        View::render('mistakes/index',compact('filter','reason','topic','topics','exam','counts','page','items','more')
            + ['title'=>'Yanlış defterim']);
    }

    public function photo(): void
    {
        $bytes = $this->repo->photo($this->user,self::number($_GET['id'] ?? null));
        if ($bytes===null) {
            http_response_code(404);
            return;
        }
        header('Cache-Control: private, no-store');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Content-Type: image/jpeg');
        header('Content-Disposition: inline; filename="soru.jpg"');
        header('Content-Length: '.strlen($bytes));
        echo $bytes;
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(): void
    {
        $item = $this->current();
        if ($item) $this->form($item);
    }

    private function form(?array $item): void
    {
        $topics = (new TopicRepository())->labels();
        $sources = $this->repo->sources($this->user);
        $values = [];
        if ($item) {
            $values = $item;
            if ($item['topic_id']) $topics[$item['topic_id']] ??= $item['topic_label'];
            else $values['custom_topic']=$item['topic_label'];
            if ($item['exam_id']) $values['source']=$item['exam_id'].':'.$item['section_code'];
            elseif ($item['source_label']) {
                $values['source']='archived';
                $sources['archived']=['source_label'=>$item['source_label'].' (silindi)','section_code'=>$item['section_code'],'exam_id'=>null];
            }
        } else {
            $query = array_filter($_GET,'is_string');
            $chosen = $query['konu'] ?? '';
            $values['topic_id']=self::number($chosen);
            if (str_starts_with($chosen,'own-')) $values['custom_topic']=$this->repo->ownTopics($this->user)[$chosen] ?? '';
            $values['source']=$query['kaynak'] ?? '';
            if ($values['source']!=='' && !isset($sources[$values['source']])) {
                View::render('errors/404',[],404);
                return;
            }
        }
        $title = $item ? 'Soruyu düzenle' : 'Yanlış defterine ekle';
        $error = '';
        $key = bin2hex(random_bytes(16));
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $values = array_filter($_POST,'is_string');
            try {
                $data = Mistake::entry($_POST,$topics,$sources,$item);
                $photo = QuestionImage::read($_FILES['photo'] ?? null);
                $remove = input('remove_photo')==='yes';
                if ($remove && $photo!==null) throw new DomainException('Yeni fotoğraf yüklemek için kaldır seçimini geri al.');
                $id = $this->repo->save($this->user,$item ? (int)$item['id'] : null,self::number(input('revision')),
                    $data,$photo,$remove,input('request_key'));
                Session::flash('message',$item ? 'Soru güncellendi.' : 'Soru yanlış defterine eklendi.');
                redirect('/yanlislar/detay?id='.$id);
            } catch (DomainException $e) {
                $error = $e->getMessage();
                if (isset($_FILES['photo']) && $_FILES['photo']['error']!==UPLOAD_ERR_NO_FILE) $error.=' Fotoğrafı yeniden seç.';
            }
        }
        View::render('mistakes/form',compact('topics','sources','values','item','title','error','key'),$error ? 422 : 200);
    }

    public function detail(): void
    {
        $item = $this->current();
        if (!$item) return;
        $error = '';
        $values = [];
        $key = bin2hex(random_bytes(16));
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $values = array_filter($_POST,'is_string');
            try {
                $this->repo->attempt($this->user,(int)$item['id'],self::number(input('revision')),Mistake::attempt($_POST),input('request_key'));
                Session::flash('message','Çözüm geçmişine eklendi.');
                redirect('/yanlislar/detay?id='.$item['id']);
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
        $topic = $item['topic_id'] ?? array_search($item['topic_label'],$this->repo->ownTopics($this->user),true);
        View::render('mistakes/detail',compact('item','values','key','error','topic')+['title'=>$item['question']],$error ? 422 : 200);
    }

    public function delete(): void
    {
        $item = $this->current();
        if (!$item) return;
        if (input('confirm')!=='yes') {
            View::render('errors/403',[],403);
            return;
        }
        try {
            $this->repo->delete($this->user,(int)$item['id'],self::number(input('revision')));
            Session::flash('message','Soru ve çözüm geçmişi silindi.');
            redirect('/yanlislar');
        } catch (DomainException $e) {
            Session::flash('message',$e->getMessage());
            redirect('/yanlislar/detay?id='.$item['id']);
        }
    }
}
