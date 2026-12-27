<?php

namespace App\Http\Controllers\Backend;

use App\Models\Role;
use Illuminate\Http\Request;
use App\Interfaces\RoleInterface;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use App\Interfaces\PermissionInterface;
use App\Http\Requests\Role\RoleStoreRequest;
use App\Http\Requests\Role\RoleUpdateRequest;

class RoleController extends Controller
{
    private $role;
    private $permission;

    function __construct(RoleInterface $role, PermissionInterface $permission)
    {

        if (!Schema::hasTable('settings') && !Schema::hasTable('users')  ) {
            abort(400);
        } 
        $this->role       = $role; 
        $this->permission = $permission; 
    }

    public function index()
    {
        $data['roles'] = $this->role->getAll();
        $data['title'] = ___('common.roles');
        return view('backend.roles.index', compact('data'));
    }

    /** $request->based_on (a Role id, optional) pre-checks the picker with
     *  that role's own permissions, so a new role combining two sets
     *  (e.g. "Teacher + Social Media") starts from one of them instead of
     *  every box unchecked. */
    public function create(Request $request)
    {
        $data['title']             = ___('common.create_role');
        $data['permissionGroups']  = group_permissions_by_category($this->permission->all());
        $data['roles']             = $this->role->getAll();
        $data['basedOnRoleId']     = $request->query('based_on');
        $basedOnRole                = $data['basedOnRoleId'] ? $this->role->show($data['basedOnRoleId']) : null;
        $data['selectedPermissions'] = $basedOnRole->permissions ?? [];
        return view('backend.roles.create', compact('data'));
    }

    public function store(RoleStoreRequest $request)
    {
        $result = $this->role->store($request);
        if($result){
            return redirect()->route('roles.index')->with('success', ___('alert.role_created_successfully'));
        }
        return redirect()->route('roles.index')->with('danger', ___('alert.something_went_wrong_please_try_again') );
    }

    public function edit($id)
    {
        $data['role']              = $this->role->show($id);
        $data['title']             = ___('common.roles');
        $data['permissionGroups']  = group_permissions_by_category($this->permission->all());
        return view('backend.roles.edit', compact('data'));
    }

    public function update(RoleUpdateRequest $request, $id)
    {
        $result = $this->role->update($request, $id);
        if($result){
            return redirect()->route('roles.index')->with('success', ___('alert.role_updated_successfully'));
        }
        return redirect()->route('roles.index')->with('danger', ___('alert.something_went_wrong_please_try_again'));
    }

    /** One table, every active role as a column (Super Admin excluded - it
     *  always has full access and can't be edited, see RoleRepository::update()),
     *  so permissions can be reviewed/changed across all roles at once instead
     *  of opening each role's edit page separately. Adding a role still goes
     *  through the normal create page; it then simply appears here as a new
     *  column. */
    public function matrix()
    {
        $data['title']            = ___('users_roles.permission_matrix');
        $data['permissionGroups'] = group_permissions_by_category($this->permission->all());
        $data['roles']            = $this->role->all()->reject(fn ($role) => (int) $role->id === \App\Enums\RoleEnum::SUPERADMIN)->values();
        return view('backend.roles.matrix', compact('data'));
    }

    public function matrixUpdate(Request $request)
    {
        $roleIds = array_filter(array_map('intval', explode(',', (string) $request->input('role_ids'))));
        $incoming = (array) $request->input('permissions', []);

        $rolePermissions = [];
        foreach ($roleIds as $roleId) {
            $rolePermissions[$roleId] = is_array($incoming[$roleId] ?? null) ? $incoming[$roleId] : [];
        }

        $result = $this->role->updateMatrix($rolePermissions);
        if ($result) {
            return redirect()->route('roles.matrix')->with('success', ___('alert.role_updated_successfully'));
        }
        return redirect()->route('roles.matrix')->with('danger', ___('alert.something_went_wrong_please_try_again'));
    }

    public function delete($id)
    {
        if($this->role->destroy($id)):
            $success[0] = ___('alert.deleted_successfully');
            $success[1] = 'success';
            $success[2] = ___('alert.deleted');
            $success[3] = ___('alert.OK');
            return response()->json($success);
        else:
            $success[0] = ___('alert.something_went_wrong_please_try_again');
            $success[1] = 'error';
            $success[2] = ___('alert.oops');
            return response()->json($success);
        endif;      
    }
}
