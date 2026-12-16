<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\RoomModel;

/** Student C — room CRUD (admin). */
final class RoomController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('admin/rooms', ['pageTitle' => 'Rooms — GymFlow Admin', 'pageScripts' => [asset('js/admin-rooms.js')]]);
    }

    public function list(Request $r): void
    {
        $this->json(['rooms' => (new RoomModel())->listAll()]);
    }

    public function save(Request $r): void
    {
        $name = Validator::maxLength(Validator::required($r->str('name'), 'Studio name and capacity (>= 1) are required.'), 80, 'Studio name');
        $capacity = $r->int('capacity');
        if ($capacity < 1) {
            throw new DomainError('Studio name and capacity (>= 1) are required.', 422);
        }
        $this->json(['id' => (new RoomModel())->save($r->int('id'), $name, $capacity)]);
    }

    public function delete(Request $r): void
    {
        (new RoomModel())->delete($r->int('id'));
        $this->json(['rooms' => (new RoomModel())->listAll()]);
    }
}
