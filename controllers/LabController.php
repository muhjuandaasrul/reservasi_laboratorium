<?php

require_once __DIR__ . '/../services/LabService.php';

class LabController
{
    private LabService $labService;

    public function __construct(PDO $pdo)
    {
        $this->labService = new LabService($pdo);
    }

    public function index(): array
    {
        return [
            'success' => true,
            'data'    => $this->labService->getAll(),
        ];
    }

    public function show(int $id): array
    {
        $lab = $this->labService->getById($id);
        if ($lab === null) {
            return [
                'success' => false,
                'message' => 'Data laboratorium tidak ditemukan.',
            ];
        }

        return [
            'success' => true,
            'data'    => $lab,
        ];
    }

    public function store(array $input): array
    {
        try {
            $id = $this->labService->create($input);
            return [
                'success' => true,
                'message' => 'Data laboratorium berhasil ditambahkan.',
                'data'    => $this->labService->getById($id),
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
            $this->labService->update($id, $input);
            return [
                'success' => true,
                'message' => 'Data laboratorium berhasil diperbarui.',
                'data'    => $this->labService->getById($id),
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
            $this->labService->delete($id);
            return [
                'success' => true,
                'message' => 'Data laboratorium berhasil dihapus.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}