<?php

/**
 * UserController – User management CRUD
 *
 * Routes (auto-registered by ApiGenerator from user.schema.json):
 *   GET    /api/users         → index()   [private]
 *   GET    /api/users/{id}    → show()    [private]
 *   POST   /api/users         → store()   [private]
 *   PUT    /api/users/{id}    → update()  [private]
 *   DELETE /api/users/{id}    → destroy() [private]
 *
 * Additional manually registered routes (in app/routes.php):
 *   GET    /api/users/trashed     → trashed()  [private]
 *   POST   /api/users/{id}/restore → restore()  [private]
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Class UserController
 */
class UserController extends Controller
{
    /**
     * List all users (paginated, soft-deleted records excluded).
     *
     * Query parameters:
     *   page     – page number (default: 1)
     *   per_page – items per page (default: 15)
     *
     * @param  Request $request
     * @return void
     */
    public function index(Request $request): void
    {
        $page    = (int) $request->get('page', 1);
        $perPage = (int) $request->get('per_page', 15);

        $result = User::paginate($page, $perPage);

        $this->paginated(
            $result['data'],
            $result['total'],
            $result['page'],
            $result['per_page']
        );
    }

    /**
     * Show a single user by ID.
     *
     * @param  Request $request  Route param: {id}
     * @return void
     */
    public function show(Request $request): void
    {
        $user = User::findOrFail($request->param('id'));
        $this->success($user);
    }

    /**
     * Create a new user.
     *
     * Expected body:
     *   name     – required, 2–255 chars
     *   email    – required, valid email, unique
     *   password – required, min 8 chars
     *   role_id  – optional integer
     *
     * @param  Request $request
     * @return void
     */
    public function store(Request $request): void
    {
        $data = $this->validate($request->all(), [
            'name'     => 'required|min:2|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8',
            'role_id'  => 'nullable|integer',
        ]);

        // Hash password before saving
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);

        $id   = User::create($data);
        $user = User::find($id);

        $this->success($user, 'User created successfully.', 201);
    }

    /**
     * Update an existing user.
     *
     * @param  Request $request  Route param: {id}
     * @return void
     */
    public function update(Request $request): void
    {
        User::findOrFail($request->param('id'));

        $data = $this->validate($request->all(), [
            'name'    => 'nullable|min:2|max:255',
            'email'   => 'nullable|email',
            'role_id' => 'nullable|integer',
        ]);

        // Hash new password if provided
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        } else {
            unset($data['password']);
        }

        User::update($request->param('id'), $data);

        $this->success(User::find($request->param('id')), 'User updated successfully.');
    }

    /**
     * Soft-delete a user (sets deleted_at; preserves the record).
     *
     * @param  Request $request  Route param: {id}
     * @return void
     */
    public function destroy(Request $request): void
    {
        User::findOrFail($request->param('id'));
        User::delete($request->param('id'));
        $this->success(null, 'User deleted successfully.');
    }

    /**
     * List all soft-deleted users.
     *
     * @param  Request $request
     * @return void
     */
    public function trashed(Request $request): void
    {
        $users = User::onlyTrashed();
        $this->success($users);
    }

    /**
     * Restore a previously soft-deleted user.
     *
     * @param  Request $request  Route param: {id}
     * @return void
     */
    public function restore(Request $request): void
    {
        User::restore($request->param('id'));
        $this->success(User::find($request->param('id')), 'User restored successfully.');
    }
}
