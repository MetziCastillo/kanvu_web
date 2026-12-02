<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\Grade;
use App\Models\Group;
use App\Models\School_group;
use App\Models\SchoolYear;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function index()
    {
        return Inertia::render('catalogs/Catalogs', [ // Asegúrate de que esta sea la ruta de tu .vue
            'careers' => Career::where('enable', 1)->get(['id', 'name']),
            'grades' => Grade::where('enable', 1)->get(['id', 'name']),
            'groups' => Group::where('enable', 1)->get(['id', 'name']),
            'schoolYears' => SchoolYear::orderBy('start_date', 'desc')->get(),
            'assignments' => School_group::with(['career', 'grade', 'group', 'schoolYear'])->get(),
        ]);
    }
}
