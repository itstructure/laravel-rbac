<?php

namespace Itstructure\LaRbac\Http\Controllers;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Gate;
use Itstructure\LaRbac\Classes\MemberToRole;
use Itstructure\LaRbac\Helpers\Helper;
use Itstructure\LaRbac\Models\{Permission, Role};
use Itstructure\LaRbac\Http\Requests\{
    UpdateUser as UpdateUserRequest,
    Delete as DeleteUserRequest
};
use Itstructure\GridView\DataProviders\EloquentDataProvider;

/**
 * Class UserController
 *
 * @package Itstructure\LaRbac\Http\Controllers
 *
 * @author Andrey Girnik <girnikandrey@gmail.com>
 */
class UserController extends Controller
{
    /**
     * @var string
     */
    private $_userModelClass;

    /**
     * UserController constructor.
     */
    public function __construct()
    {
        $this->_userModelClass = config('rbac.userModelClass');
    }

    /**
     * Get list of all users.
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function index()
    {
        /** @var Authenticatable $userModelObj */
        $userModelObj = new $this->_userModelClass();

        $dataProvider = new EloquentDataProvider($userModelObj->newQuery()->with('roles'));

        $authIdentifierName = $userModelObj->getAuthIdentifierName();

        return view('rbac::users.index', compact('dataProvider', 'authIdentifierName'));
    }

    /**
     * Render page to edit current user.
     * @param int $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function edit(int $id)
    {
        $user = $this->findOrFail($id);

        $allRoles = Role::orderBy('id', 'desc')->get();
        $currentRoles = old('roles') ?? $user->roles->pluck('id')->toArray();

        return view('rbac::users.edit', compact('user', 'allRoles', 'currentRoles'));
    }

    /**
     * Update current user data.
     * @param int $id
     * @param UpdateUserRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(int $id, UpdateUserRequest $request)
    {
        $user = $this->findOrFail($id);

        $requestedRoleIds = array_map('intval', (array)$request->input('roles', []));
        $currentRoleIds = array_map('intval', $user->roles()->pluck('roles.id')->toArray());

        $newRoleIds = [];
        foreach (Role::whereIn('id', array_unique(array_merge($requestedRoleIds, $currentRoleIds)))->get() as $role) {
            $wanted = in_array((int)$role->id, $requestedRoleIds, true);
            $has = in_array((int)$role->id, $currentRoleIds, true);

            // A role, which the current user can not assign (for example his only admin role),
            // keeps its current state. The same as the disabled checkbox in the form.
            if ($wanted !== $has && Gate::denies(Permission::ASSIGN_ROLE_FLAG, MemberToRole::make($user, $role))) {
                $wanted = $has;
            }

            if ($wanted) {
                $newRoleIds[] = (int)$role->id;
            }
        }

        // Only roles are changed here. Other user attributes from the request (name, email, password) are not filled.
        $user->roles = $newRoleIds;
        $user->save();

        return redirect()->route('show_user', compact('id'));
    }

    /**
     * Render page to show current user.
     * @param int $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function show(int $id)
    {
        $user = $this->findOrFail($id);

        return view('rbac::users.show', compact('user'));
    }

    /**
     * Delete current user data.
     * @param DeleteUserRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function delete(DeleteUserRequest $request)
    {
        foreach ($request->items as $item) {

            if (!is_numeric($item) || $request->user()->getAuthIdentifier() == $item) {
                continue;
            }

            call_user_func([
                $this->_userModelClass,
                'destroy',
            ], $item);
        }

        return redirect()->route('list_users');
    }

    /**
     * Find or fail user data.
     * @param int $id
     * @return mixed
     */
    private function findOrFail(int $id)
    {
        return Helper::retrieveUserModel($this->_userModelClass, $id);
    }
}
