<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Session, View};
use App\Repositories\{LibraryRepository, TopicRepository};
use DomainException;

final class LibraryController
{
    public function index(): void
    {
        $archived = ($_GET['arsiv'] ?? '') === '1';
        $items = (new LibraryRepository())->all((int) Auth::user()['id'], $archived);
        View::render('library/index', compact('items','archived') + ['title'=>'Kitaplığım']);
    }

    public function resource(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new LibraryRepository();
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        $source = $post ? $_POST : $_GET;
        $item = null;
        if (array_key_exists('id', $source)) {
            $id = filter_var($source['id'], FILTER_VALIDATE_INT) ?: 0;
            $item = $repo->find($user,$id);
            if (!$item || $item['archived']) {
                View::render('errors/404', [], 404);
                return;
            }
        }
        $options = (new TopicRepository())->labels();
        if (!empty($item['topic_id'])) $options[$item['topic_id']] ??= $item['topic_name'] . ' (arşiv)';
        $title = $item ? 'Kaynağı düzenle' : 'Kaynak ekle';
        $values = $item ?? ['kind'=>'book','unit'=>'page','completed_units'=>0];
        $key = bin2hex(random_bytes(16));
        $errors = [];
        if ($post) {
            $key = input('request_key');
            foreach (['kind','name','edition','unit','total_units','completed_units','link','private_note','topic_id'] as $field) {
                $values[$field] = input($field);
                if (!is_string($_POST[$field] ?? '') || !mb_check_encoding($values[$field], 'UTF-8')) {
                    $errors[$field] = 'Geçersiz alan.';
                }
            }
            foreach (['name','edition'] as $field) {
                $values[$field] = trim(preg_replace('/\s+/u',' ',$values[$field]) ?? '');
            }
            if ($values['name'] === '' || mb_strlen($values['name']) > 140) $errors['name'] = 'Kaynak adını 1–140 karakter arasında yaz.';
            if (mb_strlen($values['edition']) > 40) $errors['edition'] = 'Baskı en fazla 40 karakter olabilir.';
            if (mb_strlen($values['private_note']) > 1000) $errors['private_note'] = 'Notun en fazla 1000 karakter olabilir.';
            $units = ['book'=>['page','test'], 'tests'=>['test'], 'videos'=>['video']];
            if (!in_array($values['unit'], $units[$values['kind']] ?? [], true)) {
                $errors['unit'] = 'Kitap için sayfa veya test, test seti için test, video serisi için video seç.';
            }
            $link = $values['link'];
            if ($link !== '' && (mb_strlen($link) > 1000 || !filter_var($link,FILTER_VALIDATE_URL)
                || !in_array(strtolower((string) parse_url($link, PHP_URL_SCHEME)), ['http','https'],true)
                || parse_url($link, PHP_URL_USER) !== null || str_contains($link, '\\'))) {
                $errors['link'] = 'Geçerli bir http veya https bağlantısı yaz.';
            }
            $topic = $values['topic_id'];
            if ($topic !== '' && !isset($options[$topic])) $errors['topic_id'] = 'Listeden bir konu seç.';
            $total = $values['total_units'];
            $amount = $values['completed_units'];
            if ($total !== '' && (!ctype_digit($total) || (int) $total < 1 || (int) $total > 999999)) {
                $errors['total_units'] = 'Toplamı 1 ile 999999 arasında gir veya boş bırak.';
            }
            if ($amount !== '' && (!ctype_digit($amount) || (int) $amount > ($total === '' ? 999999 : (int) $total))) {
                $errors['completed_units'] = 'Tamamlanan miktar sıfır ile toplam arasında olmalı.';
            }
            if (!$errors) {
                $data = $values;
                $data['topic_id'] = $topic === '' ? null : (int) $topic;
                $data['total_units'] = $total === '' ? null : (int) $total;
                $data['completed_units'] = (int) $amount;
                try {
                    $id = $repo->save($user, $item ? (int) $item['id'] : null, $data, $key);
                    Session::flash('message', $item ? 'Kaynak güncellendi.' : 'Kaynak kitaplığına eklendi.');
                    redirect('/kitaplik#resource-'.$id);
                } catch (DomainException $exception) {
                    $errors['request'] = $exception->getMessage();
                    $key = bin2hex(random_bytes(16));
                }
            }
        }
        View::render('library/form', compact('title','item','options','values','errors','key'), $errors ? 422 : 200);
    }

    public function update(): void
    {
        $repo = new LibraryRepository();
        $user = (int) Auth::user()['id'];
        $id = filter_var(input('id'), FILTER_VALIDATE_INT) ?: 0;
        $item = $repo->find($user,$id);
        if (!$item) {
            View::render('errors/404', [], 404);
            return;
        }
        $action = input('action');
        if ($action === 'delete' && input('confirm') !== 'yes') {
            View::render('errors/403', [], 403);
            return;
        }
        try {
            $repo->update($user,$id,$action,input('completed_units'));
        } catch (DomainException $exception) {
            Session::flash('message', $exception->getMessage());
            redirect('/kitaplik'.($item['archived'] ? '?arsiv=1' : ''));
        }
        $message = ['progress'=>'İlerlemen güncellendi.', 'archive'=>'Kaynak arşivlendi. Günlük kayıtların korundu.',
            'restore'=>'Kaynak kitaplığına döndü.', 'delete'=>'Kaynak silindi. Günlük kayıtların korundu.'];
        Session::flash('message', $message[$action]);
        redirect('/kitaplik'.($action === 'delete' ? '?arsiv=1' : ($action === 'archive' ? '' : '#resource-'.$id)));
    }
}
