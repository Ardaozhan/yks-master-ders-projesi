<?php
declare(strict_types=1);

use App\Core\{Auth, Database, Validator};

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class,'App\\')) {
        require dirname(__DIR__).'/src/'.str_replace('\\','/',substr($class,4)).'.php';
    }
});

$command = $argv[1] ?? '';
if (!in_array($command,['new','add','disable','password'],true)
    || $argc !== (in_array($command,['new','add'],true) ? 5 : 3)) {
    fwrite(STDERR,"Usage: php database/advisor.php new SCHOOL EMAIL NAME | add SCHOOL_ID EMAIL NAME | disable EMAIL | password EMAIL\n");
    exit(1);
}

try {
    $create = in_array($command,['new','add'],true);
    $email = strtolower(trim($argv[$create ? 3 : 2]));
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254) throw new DomainException('Invalid email.');
    if ($command !== 'disable') {
        if (stream_isatty(STDIN)) throw new DomainException('Pipe password over stdin. Do not type a visible password.');
        $password = rtrim((string)fgets(STDIN),"\r\n");
        if ($errors = (new Validator())->password($password)) throw new DomainException($errors['password']);
        $hash = Auth::hash($password);
        unset($password);
    }
    $db = Database::connection();
    $db->beginTransaction();
    if ($create) {
        $name = trim($argv[4]);
        $school = trim($argv[2]);
        foreach ([$name,$school] as $index=>$value) {
            if (!$value || !mb_check_encoding($value,'UTF-8') || mb_strlen($value)>($index ? 140 : 100)
                || preg_match('/\p{C}/u',$value)) throw new DomainException('Invalid name or institution.');
        }
        if ($command==='new') {
            $db->prepare('INSERT INTO institutions (name) VALUES (?)')->execute([$school]);
            $school = $db->lastInsertId();
        } elseif (!ctype_digit($school)) {
            throw new DomainException('Invalid institution ID.');
        }
        $db->prepare("INSERT INTO users (email,full_name,password_hash,role) VALUES (?,?,?,'advisor')")
            ->execute([$email,$name,$hash]);
        $db->prepare('INSERT INTO advisors (user_id,institution_id) VALUES (?,?)')->execute([$db->lastInsertId(),$school]);
        $message = 'Created advisor for institution '.$school;
    } else {
        $q = $db->prepare("SELECT u.id FROM users u JOIN advisors a ON a.user_id=u.id
            WHERE u.role='advisor' AND u.email=? AND a.active=1 FOR UPDATE");
        $q->execute([$email]);
        $id = $q->fetchColumn();
        if (!$id) throw new DomainException('Active advisor not found.');
        if ($command==='disable') {
            $db->prepare('UPDATE advisors SET active=0 WHERE user_id=?')->execute([$id]);
            foreach (['classroom_invites','classroom_members'] as $table) {
                $db->prepare("DELETE t FROM $table t JOIN classrooms c ON c.id=t.classroom_id WHERE c.advisor_id=?")->execute([$id]);
            }
            $message = 'Advisor disabled. Invitations and sharing ended.';
        } else {
            $db->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([$hash,$id]);
            $message = 'Advisor password changed.';
        }
        $db->prepare('UPDATE users SET auth_version=auth_version+1 WHERE id=?')->execute([$id]);
    }
    $db->commit();
    echo $message."\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR,($e instanceof DomainException ? $e->getMessage() : 'Check configuration, institution ID and unique email.')."\n");
    exit(1);
}
