<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,GrowthReport,Session,View};
use App\Repositories\{ExamRepository,GrowthRepository};
use DateTimeImmutable;
use DomainException;

final class GrowthController
{
    public function index(): void
    {
        $user = (int)Auth::user()['id'];
        $post = $_SERVER['REQUEST_METHOD']==='POST';
        $days = ($post ? input('gun') : ($_GET['gun'] ?? ''))==='30' ? 30 : 7;
        $range = GrowthReport::periods(new DateTimeImmutable('today'),$days);
        $repo = new GrowthRepository();
        $error = '';
        if ($post) {
            try {
                $action = input('decision');
                $repo->decide($user,$range,input('suggestion'),input('version'),$action);
                Session::flash('message',match ($action) {
                    'tomorrow'=>'Öneri yarına kadar gizlendi.',
                    'dismiss'=>'Öneri kapatıldı. Gizlenen önerilerden geri alabilirsin.',
                    'restore'=>'Öneri yeniden açıldı.',
                });
                redirect('/gelisim?gun='.$days.'#oneriler');
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
        $report = $repo->report($user,$range);
        $exams = (new ExamRepository())->forDates($user,$range['start'],$range['end']);
        $series = GrowthReport::exams($exams);
        View::render('growth/index',compact('report','range','days','exams','series','error')+['title'=>'Gelişimim'],$error ? 422 : 200);
    }
}
