<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, LearningEntry, Session, View};
use App\Repositories\{LearningRepository, LibraryRepository, TopicRepository};
use DomainException;

final class LearningController
{
    public function entry(): void
    {
        $user = (int) Auth::user()['id'];
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        $source = $post ? $_POST : $_GET;
        $repo = new LearningRepository();
        $record = null;
        $revision = $post && isset($_POST['revision']) ? (filter_var(input('revision'),FILTER_VALIDATE_INT) ?: 0) : null;
        if (array_key_exists('id', $source)) {
            $id = filter_var($source['id'], FILTER_VALIDATE_INT) ?: 0;
            $record = $repo->find($user, $id);
            if (!$record) {
                View::render('errors/404', [], 404);
                return;
            }
            if ($post && input('remove') === 'yes') {
                try {
                    $repo->remove($user,$id,$revision);
                } catch (DomainException $error) {
                    Session::flash('message',$error->getMessage());
                    redirect('/gunluk?id='.$id);
                }
                Session::flash('message', 'Günlük kaydı silindi.');
                redirect('/bugun?tarih='.$record['studied_on']);
            }
        }
        $options = (new TopicRepository())->labels();
        if ($record && $record['topic_id'] !== null) {
            $options[$record['topic_id']] ??= $record['topic_name'] . ' (arşiv)';
        }
        $kind = $record['entry_kind'] ?? ($post ? input('entry_kind') : ($_GET['tur'] ?? 'questions'));
        if (!is_string($kind) || !isset(LearningEntry::LABELS[$kind])) {
            View::render('errors/404', [], 404);
            return;
        }
        $requested = $_GET['tarih'] ?? '';
        $day = is_string($requested) && LearningEntry::validDay($requested) ? $requested : date('Y-m-d');
        $topic = filter_var($_GET['konu'] ?? null, FILTER_VALIDATE_INT);
        $resources = (new LibraryRepository())->choices($user, $record['resource_id'] ?? null);
        $linked = filter_var($_GET['kaynak'] ?? null, FILTER_VALIDATE_INT);
        if (!$post && !$record && isset($_GET['kaynak']) && !isset($resources[$linked])) {
            View::render('errors/404', [], 404);
            return;
        }
        if (!$topic && $linked) $topic = $resources[$linked]['topic_id'] ?? null;
        $values = $record ?? ['studied_on'=>$day, 'resource_id'=>$linked ?: '', 'topic_id'=>isset($options[$topic]) ? $topic : ''];
        $errors = [];
        $key = bin2hex(random_bytes(16));
        if ($post) {
            $values = array_filter($_POST, 'is_string');
            $key = input('request_key');
            [$data, $errors] = LearningEntry::validate($_POST, $options);
            $selected = input('resource_id');
            if (!is_string($_POST['resource_id'] ?? '') || ($selected !== '' && !isset($resources[$selected]))) {
                $errors['resource_id'] = 'Kitaplığından geçerli bir kaynak seç.';
            }
            $data['resource_id'] = $selected === '' ? null : (int) $selected;
            if ($kind !== $data['entry_kind']) $errors['entry_kind'] = 'Kayıt türü değiştirilemez.';
            if (!$errors) {
                try {
                    $repo->save($user, $record ? (int) $record['id'] : null, $data, $key, $revision);
                    Session::flash('message', LearningEntry::LABELS[$kind] . ($record ? ' kaydı güncellendi.' : ' kaydı eklendi.'));
                    redirect('/bugun?tarih='.$data['studied_on']);
                } catch (DomainException $error) {
                    $errors['request'] = $error->getMessage();
                    $key = bin2hex(random_bytes(16));
                }
            }
        }
        $recent = !$record && !$post && empty($values['topic_id']) ? (new TopicRepository())->recent($user) : [];
        $title = LearningEntry::LABELS[$kind] . ($record ? ' kaydını düzenle' : ' ekle');
        View::render('plan/entry', compact('recent','title','record','kind','key','values','errors','options','resources'), $errors ? 422 : 200);
    }
}
