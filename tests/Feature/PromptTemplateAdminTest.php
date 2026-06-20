<?php

use App\Models\PromptTemplate;
use App\Models\User;

beforeEach(function () {
    PromptTemplate::query()->create([
        'version' => 'dorm-goals-v1',
        'type' => PromptTemplate::TYPE_GOALS,
        'system_prompt' => 'You are a coach. Generate goals.',
        'user_prompt_template' => "Context:\n{context}",
        'is_active' => true,
    ]);
    PromptTemplate::query()->create([
        'version' => 'dorm-goals-v2',
        'type' => PromptTemplate::TYPE_GOALS,
        'system_prompt' => 'You are a better coach. Generate better goals.',
        'user_prompt_template' => "Context:\n{context}",
        'is_active' => false,
    ]);
});

test('guests cannot access prompt templates pages', function () {
    $this->get(route('admin.prompt-templates.index'))->assertRedirect(route('login'));

    $template = PromptTemplate::query()->first();
    $this->get(route('admin.prompt-templates.edit', $template))->assertRedirect(route('login'));
    $this->patch(route('admin.prompt-templates.update', $template))->assertRedirect(route('login'));
});

test('verified users can view the prompt templates index', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.prompt-templates.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/prompt-templates/Index')
            ->has('templates', 2)
            ->has('typeOptions', 3)
        );
});

test('verified users can view the prompt template edit page', function () {
    $template = PromptTemplate::query()->first();

    $this->actingAs(User::factory()->create())
        ->get(route('admin.prompt-templates.edit', $template))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/prompt-templates/Edit')
            ->where('template.version', 'dorm-goals-v1')
            ->where('template.is_active', true)
            ->has('typeOptions', 3)
        );
});

test('verified users can update a prompt template', function () {
    $template = PromptTemplate::query()->first();

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.prompt-templates.update', $template), [
            'version' => 'dorm-goals-v1-edited',
            'system_prompt' => 'Updated system prompt content.',
            'user_prompt_template' => "Updated:\n{context}",
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.prompt-templates.edit', $template));

    $template->refresh();

    expect($template->version)->toBe('dorm-goals-v1-edited')
        ->and($template->system_prompt)->toBe('Updated system prompt content.')
        ->and($template->user_prompt_template)->toBe("Updated:\n{context}")
        ->and($template->is_active)->toBeTrue();
});

test('activating a template deactivates others of the same type', function () {
    $v1 = PromptTemplate::query()->where('version', 'dorm-goals-v1')->first();
    $v2 = PromptTemplate::query()->where('version', 'dorm-goals-v2')->first();

    expect($v1->is_active)->toBeTrue()
        ->and($v2->is_active)->toBeFalse();

    // Activate v2
    $this->actingAs(User::factory()->create())
        ->patch(route('admin.prompt-templates.update', $v2), [
            'version' => $v2->version,
            'system_prompt' => $v2->system_prompt,
            'user_prompt_template' => $v2->user_prompt_template,
            'is_active' => true,
        ])
        ->assertRedirect();

    $v1->refresh();
    $v2->refresh();

    expect($v1->is_active)->toBeFalse()
        ->and($v2->is_active)->toBeTrue();
});

test('activeVersion returns the active version or fallback', function () {
    // When an active template exists
    expect(PromptTemplate::activeVersion(PromptTemplate::TYPE_GOALS))->toBe('dorm-goals-v1');

    // When no active template exists (deactivate the active one)
    PromptTemplate::query()->update(['is_active' => false]);
    expect(PromptTemplate::activeVersion(PromptTemplate::TYPE_GOALS))->toBe('dorm-goals-v1'); // fallback
});
