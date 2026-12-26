<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, ClassExample, Session, View};
use App\Repositories\{ClassReportRepository, InstitutionRepository};
use DomainException;

final class InstitutionController
{
    private function number(mixed $value): int
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 0;
    }

    private function period(): array
    {
        $days = ($_GET['gun'] ?? '') === '30' ? 30 : 7;
        return [$days,date('Y-m-d',strtotime('-'.($days-1).' days'))];
    }

    public function example(): void
    {
        [$days] = $this->period();
        $member = isset($_GET['uye']) ? $this->number($_GET['uye']) : null;
        $data = ClassExample::report($days,$member);
        if (!$data) {
            View::render('errors/404', [], 404);
            return;
        }
        View::render($member ? 'institution/student' : 'institution/panel',$data);
    }

    public function panel(): void
    {
        $advisor = (int)Auth::user()['id'];
        $repo = new InstitutionRepository();
        $classes = $repo->classrooms($advisor);
        $class = isset($_GET['sinif']) ? $this->number($_GET['sinif']) : (int)array_key_first($classes);
        if (($classes || isset($_GET['sinif'])) && !isset($classes[$class])) {
            View::render('errors/404', [], 404);
            return;
        }
        [$days,$start] = $this->period();
        $report = new ClassReportRepository();
        $students = $class ? $report->roster($advisor,$class,$start) : [];
        $topics = $students ? $report->topics($advisor,$class,$start) : [];
        $pending = $class ? $repo->pending($advisor,$class) : [];
        $issued = Session::pull('issued');
        if (!in_array($issued['id'] ?? 0,array_map('intval',array_column($pending,'id')),true)) $issued = null;
        $error = Session::pull('class_error');
        View::render('institution/panel',compact('classes','class','students','topics','days','start','pending','issued','error')
            + ['title'=>'Sınıflarım']);
    }

    public function manage(): void
    {
        $advisor = (int)Auth::user()['id'];
        $repo = new InstitutionRepository();
        $class = $this->number(input('class_id'));
        $id = $this->number(input('id'));
        $action = input('action');
        try {
            if ($action === 'create') {
                $class = $repo->createClass($advisor,input('name'));
                $message = 'Sınıf oluşturuldu. Öğrencileriniz için davet kodu oluşturabilirsiniz.';
            } elseif ($action === 'invite') {
                Session::flash('issued',$repo->invite($advisor,$class));
                $message = 'Davet kodu hazır. Kodu yalnızca bir öğrenciyle paylaşın.';
            } elseif ($action === 'cancel' || ($action === 'remove' && input('confirm')==='yes')) {
                $repo->remove($advisor,$class,$id,$action==='cancel');
                $message = $action==='cancel' ? 'Davet iptal edildi.' : 'Öğrenciyle paylaşım sonlandırıldı.';
            } else {
                throw new DomainException('İşlemi kontrol edip yeniden deneyin.');
            }
            Session::flash('message',$message);
        } catch (DomainException $e) {
            Session::flash('class_error',$e->getMessage());
            if (!isset($repo->classrooms($advisor)[$class])) $class = 0;
        }
        redirect('/kurum/panel'.($class ? '?sinif='.$class.'&gun='.(input('days')==='30' ? 30 : 7) : ''));
    }

    public function student(): void
    {
        $advisor = (int)Auth::user()['id'];
        $class = $this->number($_GET['sinif'] ?? null);
        $member = $this->number($_GET['uye'] ?? null);
        [$days,$start] = $this->period();
        $report = new ClassReportRepository();
        $student = $report->roster($advisor,$class,$start,$member)[0] ?? null;
        if (!$student) {
            View::render('errors/404', [], 404);
            return;
        }
        $topics = $report->topics($advisor,$class,$start,$member);
        $exams = $report->exams($advisor,$class,$start,$member);
        View::render('institution/student',compact('student','topics','exams','class','member','days','start')
            + ['title'=>'Öğrenci özeti']);
    }

    public function sharing(): void
    {
        $student = (int)Auth::user()['id'];
        $repo = new InstitutionRepository();
        $membership = $repo->membership($student);
        $preview = $error = null;
        if ($_SERVER['REQUEST_METHOD']==='GET') Session::pull('join_request');
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $pending = Session::pull('join_request');
            try {
                if (!$membership && input('action')==='preview') {
                    $preview = $repo->preview(input('code'));
                    $nonce = bin2hex(random_bytes(16));
                    Session::flash('join_request',['id'=>(int)$preview['id'],'digest'=>$preview['code_hash'],
                        'nonce'=>$nonce,'student'=>$student]);
                    $preview['nonce'] = $nonce;
                } elseif (!$membership && input('action')==='join' && input('confirm')==='yes'
                    && $pending && $pending['student']===$student && hash_equals($pending['nonce'],input('nonce'))) {
                    $repo->join($student,$pending['id'],$pending['digest']);
                    Session::flash('message','Sınıfa katıldın. Paylaşımı buradan dilediğin zaman durdurabilirsin.');
                    redirect('/profil/kurum');
                } elseif ($membership && input('action')==='leave' && input('confirm')==='yes') {
                    $repo->leave($student,$this->number(input('id')));
                    Session::flash('message','Kurum bağlantın sonlandırıldı. Kendi kayıtların korunuyor.');
                    redirect('/profil/kurum');
                } else {
                    throw new DomainException('Bağlantıyı kontrol edip işlemi yeniden onayla.');
                }
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
        View::render('institution/sharing',compact('membership','preview','error')+['title'=>'Kurum bağlantım'],$error ? 422 : 200);
    }
}
