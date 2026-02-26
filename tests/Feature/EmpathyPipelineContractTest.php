<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Exceptions\EmpathyKernelRequiredException;
use App\Models\EmpathyMap;
use App\Models\Script;

test('buildEmpathyKernel returns null when no empathy_map_id', function () {
    $script = Script::factory()->create();

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $result = $method->invoke($orchestrator, $script);

    expect($result)->toBeNull();
});

test('buildEmpathyKernel returns kernel when empathy_map_id set', function () {
    $map = EmpathyMap::factory()->create();
    $script = Script::factory()->create(['empathy_map_id' => $map->id]);

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $result = $method->invoke($orchestrator, $script);

    expect($result)->toBeInstanceOf(\App\Ai\Support\EmpathyKernel::class);
});

test('buildEmpathyKernel throws when map deleted and required is true', function () {
    // Create script with a valid map, then simulate a dangling reference
    // by setting empathyMap relation to null while empathy_map_id remains set
    $script = Script::factory()->create();
    $script->empathy_map_id = 99999;
    $script->setRelation('empathyMap', null);

    config(['venditorix.empathy_kernel.required' => true]);

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $method->invoke($orchestrator, $script);
})->throws(EmpathyKernelRequiredException::class);

test('buildEmpathyKernel returns null when map deleted and required is false', function () {
    // Create script with a valid map, then simulate a dangling reference
    $script = Script::factory()->create();
    $script->empathy_map_id = 99999;
    $script->setRelation('empathyMap', null);

    config(['venditorix.empathy_kernel.required' => false]);

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $result = $method->invoke($orchestrator, $script);

    expect($result)->toBeNull();
});
