<?php

namespace App\Support;

use App\Models\School;
use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

class NotificationMockFactory
{
    protected \Faker\Generator $faker;
    protected ?School $school = null;

    public function __construct()
    {
        $this->faker = Faker::create();
    }

    /**
     * Set the school context for mock data generation.
     */
    public function setSchool(School $school): self
    {
        $this->school = $school;
        return $this;
    }

    /**
     * Resolve and instantiate a notification class with mock data.
     */
    public function make(string $className): ?object
    {
        if (!class_exists($className)) {
            return null;
        }

        $reflection = new ReflectionClass($className);
        $constructor = $reflection->getConstructor();

        if (!$constructor) {
            return new $className();
        }

        $parameters = $constructor->getParameters();
        $dependencies = $this->resolveParameters($parameters);

        return $reflection->newInstanceArgs($dependencies);
    }

    /**
     * Resolve constructor parameters.
     */
    protected function resolveParameters(array $parameters): array
    {
        $resolved = [];

        foreach ($parameters as $parameter) {
            $resolved[] = $this->resolveParameter($parameter);
        }

        return $resolved;
    }

    /**
     * Resolve a single parameter.
     */
    protected function resolveParameter(ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();
        $name = $parameter->getName();

        // 1. Handle Class/Interface types (Models usually)
        if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
            $className = $type->getName();
            return $this->resolveClassDependency($className, $name);
        }

        // 2. SMART FALLBACK: If no type hint, check the variable name (e.g., $student, $school)
        if (!$type || $type->getName() === 'mixed') {
            $nameLower = strtolower($name);
            $modelMap = [
                'studentfee' => \App\Models\StudentFee::class,
                'student'    => \App\Models\Student::class,
                'school'     => \App\Models\School::class,
                'user'       => \App\Models\User::class,
                'staff'      => \App\Models\Staff::class,
                'record'     => \App\Models\StudentBehaviorRecord::class,
                'fee'        => \App\Models\StudentFee::class,
            ];

            foreach ($modelMap as $key => $class) {
                if (str_contains($nameLower, $key)) {
                    return $this->resolveClassDependency($class, $name);
                }
            }
        }

        // 3. Handle named primitives (amount, otp, slug)
        return $this->resolvePrimitive($name, ($type instanceof \ReflectionNamedType) ? $type->getName() : null);
    }

    /**
     * Resolve a class dependency (usually an Eloquent Model).
     */
    protected function resolveClassDependency(string $className, string $paramName): mixed
    {
        // If it's a model, try to find an existing one or create a dummy
        if (is_subclass_of($className, Model::class)) {
            // Special case for School - always try to use the set school or get the first one
            if ($className === School::class) {
                return $this->school ?? School::first() ?? $this->createMockModel($className);
            }

            // Try to find a record that belongs to this school if possible
            $query = $className::query();
            if ($this->school && Schema::hasColumn((new $className)->getTable(), 'school_id')) {
                $query->where('school_id', $this->school->id);
            }

            return $query->first() ?? $this->createMockModel($className);
        }

        // Fallback for non-model classes (interfaces not supported yet)
        return null;
    }

    /**
     * Create a very basic mock model if one doesn't exist.
     * Note: This is a fallback. In a real system, we might use Factories.
     */
    protected function createMockModel(string $className): Model
    {
        $model = new $className();
        
        // If we have a school context, try to associate it
        if ($this->school && Schema::hasColumn($model->getTable(), 'school_id')) {
            $model->school_id = $this->school->id;
            // Also try to set the 'school' relation manually to avoid DB hits or null errors in constructors
            if (method_exists($model, 'school')) {
                $model->setRelation('school', $this->school);
            }
        }

        // DEEP MOCKING: Ensure critical relationships are satisfied for complex models
        if ($className === \App\Models\StudentFee::class) {
            $student = \App\Models\Student::first() ?? $this->createMockModel(\App\Models\Student::class);
            $model->setRelation('student', $student);
            
            $feeGroup = \App\Models\FeeGroup::first(); // Assuming FeeGroup exists
            if ($feeGroup) $model->setRelation('feeGroup', $feeGroup);
            
            $model->due_amount = 1000;
        }

        if ($className === \App\Models\StudentBehaviorRecord::class) {
            $student = \App\Models\Student::first() ?? $this->createMockModel(\App\Models\Student::class);
            $model->setRelation('student', $student);
            $model->type = 'Negative';
            $model->record_date = now();
        }

        return $model;
    }

    /**
     * Resolve primitive types based on parameter name.
     */
    protected function resolvePrimitive(string $name, ?string $type): mixed
    {
        $name = strtolower($name);

        if (str_contains($name, 'otp') || str_contains($name, 'code')) {
            return '123456';
        }

        if (str_contains($name, 'amount') || str_contains($name, 'fee')) {
            return 1000;
        }

        if (str_contains($name, 'password')) {
            return 'password123';
        }

        if (str_contains($name, 'date')) {
            return now()->toDateString();
        }

        if (str_contains($name, 'slug') || str_contains($name, 'type') || str_contains($name, 'item')) {
            return 'test-item';
        }

        if (str_contains($name, 'exam') || str_contains($name, 'title') || str_contains($name, 'subject')) {
            return 'Test Entry';
        }

        if ($type === 'string' || is_null($type)) {
            return "Test " . Str::title(str_replace('_', ' ', $name));
        }

        if ($type === 'int' || $type === 'float') {
            return 1;
        }

        if ($type === 'bool') {
            return true;
        }

        if ($type === 'array') {
            return [];
        }

        return null;
    }
}
