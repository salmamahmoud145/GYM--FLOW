<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Auth;
use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\MemberModel;


final class ProfileController extends Controller
{
    public function show(Request $r): void
    {
        $this->render('member/profile', ['pageTitle' => 'My Profile — GymFlow', 'pageScripts' => [asset('js/profile.js')]]);
    }

    public function update(Request $r): void
    {
        try {
            $name = Validator::maxLength(Validator::required($r->str('name'), 'Full name cannot be empty.'), 120, 'Name');
            $phone = Validator::phone(Validator::maxLength($r->str('phone'), 30, 'Phone'));
            $emergency = Validator::maxLength($r->str('emergency'), 200, 'Emergency contact');
        } catch (DomainError $e) {
            $this->fail($e->getMessage(), 422);
        }
        (new MemberModel())->updateProfile($this->userId(), $name, $phone ?: null, $emergency ?: null);
        Auth::refresh();
        $this->json(['user' => Auth::user()]);
    }
}
