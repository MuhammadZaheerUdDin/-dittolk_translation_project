<?php
// app/Services/TranslationService.php
namespace App\Services;

use App\Repositories\Interfaces\TranslationRepositoryInterface;

class TranslationService
{
    protected TranslationRepositoryInterface $translationRepository;

    public function __construct(TranslationRepositoryInterface $translationRepository)
    {
        $this->translationRepository = $translationRepository;
    }

    public function store(array $data)
    {
        return $this->translationRepository->createOrUpdate($data);
    }

    public function search(array $filters)
    {
        return $this->translationRepository->search($filters);
    }

    public function export()
    {
        return $this->translationRepository->all();
    }
}
