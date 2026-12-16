<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\TrainerModel;
use GymFlow\Models\UserModel;

/** Student C — trainer CRUD (admin). */
final class TrainerController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('admin/trainers', ['pageTitle' => 'Trainers — GymFlow Admin', 'pageScripts' => [asset('js/admin-trainers.js')]]);
    }

    public function list(Request $r): void
    {
        $this->json(['trainers' => (new TrainerModel())->listAll()]);
    }

    public function save(Request $r): void
    {
        $id = $r->int('id');
        $name = Validator::maxLength(Validator::required($r->str('name'), 'Valid trainer name and email are required.'), 120, 'Name');
        $email = Validator::email($r->str('email'), 'Valid trainer name and email are required.');
        $specialty = Validator::maxLength($r->str('specialty'), 120, 'Specialty');
        $bio = $r->str('bio');
        $status = Validator::oneOf($r->str('status', 'active'), ['active', 'inactive'], 'Unknown trainer status.');
        $users = new UserModel();
        $trainers = new TrainerModel();

        if ($users->emailTaken($email, $id)) {
            throw new DomainError('Email is already assigned to another user.', 409);
        }
        $temporaryPassword = null;
        if ($id > 0) {
            if (!$trainers->exists($id)) {
                throw new DomainError('Trainer not found.', 404);
            }
            $trainers->update($id, $email, $name, $specialty, $bio, $status);
        } else {
            $temporaryPassword = bin2hex(random_bytes(6)) . 'A1!';
            $id = $trainers->createWithAccount($email, password_hash($temporaryPassword, PASSWORD_DEFAULT), $name, $specialty, $bio);
        }
        $this->json(['id' => $id, 'temporaryPassword' => $temporaryPassword]);
    }
}
