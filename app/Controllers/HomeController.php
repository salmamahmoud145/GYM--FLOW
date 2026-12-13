<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\Request;
use GymFlow\Models\PlanModel;


final class HomeController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('public/home', ['pageTitle' => 'GymFlow — Premium Gym & Fitness Membership Management', 'pageScripts' => [asset('js/home.js')], 'plans' => (new PlanModel())->listForDisplay()], 'public');
    }
}
