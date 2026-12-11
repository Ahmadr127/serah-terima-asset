@include('directory-users.form', [
    'isEdit' => true,
    'user' => $user,
    'units' => $units,
    'roles' => $roles,
    'currentRole' => $currentRole,
    'error' => $error,
])
