<?php

namespace App\Enums;

enum TrainingComparisonScopeType: string
{
    case SameFeatureSetMultiModel = 'same_feature_set_multi_model';
    case SameModelMultiFeatureSet = 'same_model_multi_feature_set';
    case MixedTrainingScope = 'mixed_training_scope';
}
