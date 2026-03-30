<?php

namespace App\Enums;

enum FeatureComparisonScopeType: string
{
    case SchemaMetadata = 'schema_metadata';
    case BuildMetadata = 'build_metadata';
}
