<?php

require_once __DIR__ . '/../services/UserService.php';

class UserController
{
    private UserService $userService;

    public function __construct(PDO $pdo)
    {
        $this->userService = new UserService($pdo);
    }

    public function index(): array
    {
        return [
            'success' => true,
            'data'    => $this->userService->getAll(),
        ];
    }

    public function show(int $id): array
    {
        $user = $this->userService->getById($id);
        if ($user === null) {
            return [
                'success' => false,
                'message' => 'Data user tidak ditemukan.',
            ];
        }

        return [
            'success' => true,
            'data'    => $user,
        ];
    }

    public function store(array $input): array
    {
        try {
            $id = $this->userService->create($input);
            return [
                'success' => true,
                'message' => 'Data user berhasil ditambahkan.',
                'data'    => $this->userService->getById($id),
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function update(int $id, array $input): array
    {
        try {
            $this->userService->update($id, $input);
            return [
                'success' => true,
                'message' => 'Data user berhasil diperbarui.',
                'data'    => $this->userService->getById($id),
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function destroy(int $id): array
    {
        try {
            $this->userService->delete($id);
            return [
                'success' => true,
                'message' => 'Data user berhasil dihapus.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}