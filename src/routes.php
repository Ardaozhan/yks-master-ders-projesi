<?php

declare(strict_types=1);

use App\Controllers\{HomeController, AuthController, CatalogController, PlanController, AdminController};
use App\Controllers\SummaryController;
use App\Controllers\{ProgressController, HistoryController, ProfileController};
use App\Controllers\Api\PlanApiController;
use App\Controllers\InstitutionController;
use App\Controllers\StudyController;
use App\Controllers\LearningController;
use App\Controllers\GoalController;
use App\Controllers\LibraryController;
use App\Controllers\ExamController;
use App\Controllers\MistakeController;
use App\Controllers\GrowthController;
use App\Controllers\AccountController;
use App\Controllers\Api\JournalController;

$router->add('GET','/api/v1/session',[JournalController::class,'session'],['auth','role:student']);
$router->add('GET','/api/v1/records',[JournalController::class,'index'],['auth','role:student']);
$router->add('GET','/api/v1/records/{id}',[JournalController::class,'show'],['auth','role:student']);
foreach (['POST','PUT','DELETE'] as $verb) {
    $path = $verb==='POST' ? '/api/v1/records' : '/api/v1/records/{id}';
    $router->add($verb,$path,[JournalController::class,'write'],['auth','role:student','csrf']);
}

$router->add('GET','/profil/hesap',[AccountController::class,'manage'],['auth','role:student']);
$router->add('POST','/profil/hesap',[AccountController::class,'manage'],['auth','role:student','csrf']);

$router->add('GET','/gelisim',[GrowthController::class,'index'],['auth','role:student']);
$router->add('POST','/gelisim/oneri',[GrowthController::class,'index'],['auth','role:student','csrf']);

foreach (['/yanlislar'=>'index','/yanlislar/yeni'=>'create','/yanlislar/duzenle'=>'edit',
    '/yanlislar/detay'=>'detail','/yanlislar/gorsel'=>'photo'] as $path=>$action) {
    $router->add('GET',$path,[MistakeController::class,$action],['auth','role:student']);
}
foreach (['/yanlislar/yeni'=>'create','/yanlislar/duzenle'=>'edit','/yanlislar/cozum'=>'detail','/yanlislar/sil'=>'delete'] as $path=>$action) {
    $router->add('POST',$path,[MistakeController::class,$action],['auth','role:student','csrf']);
}

foreach (['/denemeler'=>'index','/denemeler/yeni'=>'form','/denemeler/duzenle'=>'form','/denemeler/sonuc'=>'detail'] as $path=>$action) {
    $router->add('GET', $path, [ExamController::class,$action], ['auth','role:student']);
}
$router->add('POST', '/denemeler/kaydet', [ExamController::class,'form'], ['auth','role:student','csrf']);
$router->add('POST', '/denemeler/sil', [ExamController::class,'delete'], ['auth','role:student','csrf']);

foreach (['/hedefler'=>[GoalController::class, 'index'], '/kitaplik/kaynak'=>[LibraryController::class, 'resource']] as $path=>$handler) {
    $router->add('GET', $path, $handler, ['auth','role:student']);
    $router->add('POST', $path, $handler, ['auth','role:student','csrf']);
}
$router->add('GET', '/kitaplik', [LibraryController::class,'index'], ['auth','role:student']);
$router->add('POST', '/kitaplik/guncelle', [LibraryController::class,'update'], ['auth','role:student','csrf']);

$router->add('GET', '/gunluk', [LearningController::class, 'entry'], ['auth','role:student']);
$router->add('POST', '/gunluk', [LearningController::class, 'entry'], ['auth','role:student','csrf']);

foreach (['/calisma'=>'session','/tercihler'=>'preferences'] as $route=>$method) {
    $router->add('GET', $route, [StudyController::class, $method], ['auth','role:student']);
    $router->add('POST', $route, [StudyController::class, $method], ['auth','role:student','csrf']);
}
$router->add('POST', '/plan/tasi', [StudyController::class,'carry'], ['auth','role:student','csrf']);

$router->add('GET', '/', [HomeController::class, 'index']);
$router->add('GET', '/tanitim', [HomeController::class, 'intro']);
$router->add('GET','/kurum/ornek',[InstitutionController::class,'example']);
$router->add('GET','/kurum/panel',[InstitutionController::class,'panel'],['auth','role:advisor']);
$router->add('POST','/kurum/panel',[InstitutionController::class,'manage'],['auth','role:advisor','csrf']);
$router->add('GET','/kurum/ogrenci',[InstitutionController::class,'student'],['auth','role:advisor']);
$router->add('GET','/profil/kurum',[InstitutionController::class,'sharing'],['auth','role:student']);
$router->add('POST','/profil/kurum',[InstitutionController::class,'sharing'],['auth','role:student','csrf']);
foreach (['GET', 'POST'] as $method) {
    $middleware = $method === 'POST' ? ['guest', 'csrf'] : ['guest'];
    $router->add($method, '/kayit', [AuthController::class, 'register'], $middleware);
    $router->add($method, '/parola-yenile', [AccountController::class, 'recover'], $middleware);
    $router->add($method, '/kurum', [AuthController::class, 'institution'], $middleware);
    $router->add($method, '/giris', [AuthController::class, 'login'], $middleware);
}
$router->add('POST', '/cikis', [AuthController::class, 'logout'], ['auth', 'csrf']);
$router->add('GET', '/katalog', [CatalogController::class, 'index'], ['auth']);
$router->add('GET', '/api/konular', [CatalogController::class, 'topicsJson'], ['auth']);
$router->add('GET', '/api/subjects', [CatalogController::class, 'subjectsJson'], ['auth', 'role:student']);
foreach (['GET' => 'index', 'POST' => 'create'] as $method => $action) {
    $router->add($method, '/api/plans', [PlanApiController::class, $action],
        $method === 'GET' ? ['auth', 'role:student'] : ['auth', 'role:student', 'csrf']);
}
foreach (['GET' => 'show', 'PUT' => 'update', 'DELETE' => 'delete'] as $method => $action) {
    $router->add($method, '/api/plans/{id}', [PlanApiController::class, $action],
        $method === 'GET' ? ['auth', 'role:student'] : ['auth', 'role:student', 'csrf']);
}
$router->add('PATCH', '/api/plans/{id}/status', [PlanApiController::class, 'status'],
    ['auth', 'role:student', 'csrf']);
$router->add('GET', '/bugun', [PlanController::class, 'today'], ['auth', 'role:student']);
$router->add('GET', '/haftalik', [SummaryController::class, 'index'], ['auth', 'role:student']);
$router->add('GET', '/ilerleme', [ProgressController::class, 'index'], ['auth', 'role:student']);
$router->add('POST', '/ilerleme', [ProgressController::class, 'store'], ['auth', 'role:student', 'csrf']);
$router->add('GET', '/gecmis', [HistoryController::class, 'index'], ['auth', 'role:student']);
$router->add('GET', '/gecmis/detay', [HistoryController::class, 'detail'], ['auth', 'role:student']);
$router->add('GET', '/profil', [ProfileController::class, 'index'], ['auth', 'role:student']);
$router->add('POST', '/profil', [ProfileController::class, 'store'], ['auth', 'role:student', 'csrf']);
$router->add('GET', '/plan/yeni', [PlanController::class, 'create'], ['auth', 'role:student']);
$router->add('GET', '/plan/duzenle', [PlanController::class, 'edit'], ['auth', 'role:student']);
$router->add('POST', '/plan', [PlanController::class, 'store'], ['auth', 'role:student', 'csrf']);
$router->add('POST', '/plan/guncelle', [PlanController::class, 'update'], ['auth', 'role:student', 'csrf']);
$router->add('POST', '/plan/sil', [PlanController::class, 'delete'], ['auth', 'role:student', 'csrf']);
$router->add('POST', '/plan/durum', [PlanController::class, 'status'], ['auth', 'role:student', 'csrf']);
$router->add('GET', '/yonetim', [AdminController::class, 'index'], ['auth', 'role:admin']);
foreach (['/ders' => 'subject', '/ders/guncelle' => 'updateSubject', '/konu' => 'topic',
    '/konu/guncelle' => 'updateTopic', '/durum' => 'toggle'] as $path => $method) {
    $router->add('POST', '/yonetim' . $path, [AdminController::class, $method], ['auth', 'role:admin', 'csrf']);
}
