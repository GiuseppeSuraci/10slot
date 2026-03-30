<?php

namespace App\Services\Training;

class AlgorithmRegistryService
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function supported(): array
    {
        return [
            'logistic_regression' => ['max_iter' => 1000, 'solver' => 'lbfgs'],
            'random_forest' => ['n_estimators' => 200, 'min_samples_leaf' => 1, 'n_jobs' => -1],
            'lightgbm' => ['n_estimators' => 200, 'learning_rate' => 0.05, 'num_leaves' => 31],
            'xgboost' => ['n_estimators' => 200, 'learning_rate' => 0.05, 'max_depth' => 6, 'n_jobs' => 1],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultsFor(string $algorithmFamily): array
    {
        return $this->supported()[$algorithmFamily] ?? [];
    }
}
