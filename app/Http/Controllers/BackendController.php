<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

/**
 * BackendController
 *
 * Lightweight demo API for user management backed by a private JSON file
 * stored at storage/app/private/users.json.
 */
class BackendController extends Controller
{
    private array $users = [];

    // Use private disk and a simple filename
    private string $disk = 'private';
    private string $file = 'users.json';

    public function __construct()
    {
        // Load users from JSON file into memory
        $loaded = $this->loadUsers();
        // If file doesn't exist, return null; if empty/invalid, return empty array
        $this->users = is_array($loaded) ? $loaded : [];
        // Ensure the initial file exists (empty) if it was missing
        if ($loaded === null) {
            $this->saveUsers($this->users);
        }
    }

    /**
     * Handle GET /backend/{id}
     */
    public function get(int $id = 0)
    {
        // if id is gte than 0 and user exists
        if ($id > 0 && isset($this->users[$id])) {
            return response()->json($this->sanitizeUser($this->users[$id]), Response::HTTP_OK);
        }
        // if not found respond with 404
        return response()->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
    }

    /**
     * Handle GET /backend — return all users
     */
    public function getAll(): \Illuminate\Http\JsonResponse
    {
        // Sanitize all users before returning
        $sanitized = array_map(
            fn($user) => $this->sanitizeUser($user),
            $this->users
        );
        return response()->json(array_values($sanitized));
    }

    /**
     * Handle POST /backend — create a new user
     * Required: name, email, password
     * Optional: email_verified_at (ISO8601), remember_token
     */
    public function create(Request $request)
    {
        $name = trim((string) $request->input('name'));
        $email = trim((string) $request->input('email'));
        $password = (string) $request->input('password');
        $emailVerifiedAt = $request->input('email_verified_at');
        $rememberToken = $request->input('remember_token');

        $errors = [];
        if ($name === '') $errors['name'] = 'The name field is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'A valid email is required.';
        if ($password === '' || strlen($password) < 6) $errors['password'] = 'Password must be at least 6 characters.';
        if (!empty($errors)) {
            return response()->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!$this->isEmailUnique($email)) {
            return response()->json(['error' => 'Email already taken.'], Response::HTTP_CONFLICT);
        }

        $nextId = empty($this->users) ? 1 : (max(array_keys($this->users)) + 1);
        $now = now()->toISOString();

        $user = [
            'id' => $nextId,
            'name' => $name,
            'email' => $email,
            'email_verified_at' => $emailVerifiedAt ?: null,
            'password' => Hash::make($password),
            'remember_token' => $rememberToken ?: null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->users[$nextId] = $user;
        $this->saveUsers($this->users);

        return response()->json([
            'message' => 'User created',
            'user' => $this->sanitizeUser($user)
        ], Response::HTTP_CREATED);
    }

    /**
     * Handle PUT /backend/{id} — update an existing user
     * Allowed fields: name, email, password, email_verified_at, remember_token
     */
    public function update(int $id, Request $request)
    {
        if (!isset($this->users[$id])) {
            return response()->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $user = $this->users[$id];
        $input = $request->only(['name', 'email', 'password', 'email_verified_at', 'remember_token']);

        if (array_key_exists('name', $input)) {
            $name = trim((string) $input['name']);
            if ($name === '') return response()->json(['error' => 'The name field is required.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            $user['name'] = $name;
        }
        if (array_key_exists('email', $input)) {
            $email = trim((string) $input['email']);
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return response()->json(['error' => 'A valid email is required.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (!$this->isEmailUnique($email, $id)) {
                return response()->json(['error' => 'Email already taken.'], Response::HTTP_CONFLICT);
            }
            $user['email'] = $email;
        }
        if (array_key_exists('password', $input)) {
            $password = (string) $input['password'];
            if ($password !== '') {
                if (strlen($password) < 6) return response()->json(['error' => 'Password must be at least 6 characters.'], Response::HTTP_UNPROCESSABLE_ENTITY);
                $user['password'] = Hash::make($password);
            }
        }
        if (array_key_exists('email_verified_at', $input)) {
            $user['email_verified_at'] = $input['email_verified_at'] ?: null;
        }
        if (array_key_exists('remember_token', $input)) {
            $user['remember_token'] = $input['remember_token'] ?: null;
        }

        $user['updated_at'] = now()->toISOString();
        $this->users[$id] = $user;
        $this->saveUsers($this->users);

        return response()->json([
            'message' => 'User updated',
            'user' => $this->sanitizeUser($user)
        ], Response::HTTP_OK);
    }

    /**
     * Handle DELETE /backend/{id} — delete a user
     */
    public function delete(int $id)
    {
        if (!isset($this->users[$id])) {
            return response()->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }
        $deleted = $this->sanitizeUser($this->users[$id]);
        unset($this->users[$id]);
        $this->saveUsers($this->users);
        return response()->json(['message' => 'User deleted', 'user' => $deleted], Response::HTTP_OK);
    }

    // -------------------- Helpers --------------------

    /**
     * Remove sensitive attributes from the public representation.
     * Sensitive: password hash, remember_token.
     */
    private function sanitizeUser(array $user): array
    {
        $copy = $user;
        unset($copy['password'], $copy['remember_token']);
        return $copy;
    }

    /**
     * Check if email is unique among stored users (optionally excluding one ID).
     */
    private function isEmailUnique(string $email, ?int $exceptId = null): bool
    {
        foreach ($this->users as $uid => $u) {
            if ($u['email'] === $email && $uid !== $exceptId) {
                return false;
            }
        }
        return true;
    }

    /**
     * Load users from JSON file. Returns null if file is missing,
     * empty array if empty/invalid, or the decoded array on success.
     */
    private function loadUsers(): ?array
    {
        try {
            // if file doesnt exist, return null
            if (!Storage::disk($this->disk)->exists($this->file)) {
                return null;
            }
            // get file contents 
            $json = Storage::disk($this->disk)->get($this->file);
            // if empty, return empty array
            if ($json === '' || $json === null) return [];
            // decode JSON with error handling
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            // validate structure
            return is_array($data) ? $data : [];
        } catch (\Throwable $e) {
            // For demo purposes, fall back to empty on any read/parse error
            return [];
        }
    }

    /**
     * Persist users to JSON file. For demo purposes, write errors are ignored.
     */
    private function saveUsers(array $users): void
    {
        try {
            Storage::disk($this->disk)->put($this->file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } catch (\Throwable $e) {
            // Intentionally ignored in this demo
        }
    }
}
