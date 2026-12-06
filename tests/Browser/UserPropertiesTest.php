<?php

declare(strict_types=1);

use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\UserProperties\Contracts\PropertyNamespaces;
use Cbox\Id\UserProperties\Models\PropertyDocument;
use Cbox\Id\UserProperties\Models\PropertyNamespace;

/**
 * USER PROPERTIES, DRAWN: a namespace's grants with Write pulling Read along, and a
 * person's documents edited as JSON on their own page.
 */
it('creates a namespace, grants an app write and read, and saves it', function (): void {
    installedDeployment();
    actAsEnvironmentAdminOfATenant();
    confirmEnvironmentStepUp();
    $planner = app(ClientRegistry::class)->register(new NewClient('Planner', ClientType::Confidential))->client;
    app(ClientRegistry::class)->register(new NewClient('Dashboard', ClientType::Confidential));

    $page = visit(envConsole('/user-properties'));
    $page->assertSee('User properties')
        ->fill('name', 'app_switcher')
        ->click('button:has-text("Create namespace")')
        ->assertSee('Namespace app_switcher created')
        ->assertSee('Planner')
        ->assertSee('Dashboard')
        ->click('label:has-text("Write Planner")')
        // Ticking Write ticked Read: a writer is always a reader.
        ->assertScript('Array.from(document.querySelectorAll("button[role=checkbox][data-state=checked]")).length', 2)
        ->click('button:has-text("Save grants")')
        ->assertSee('Grants saved.')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: 'user-properties-namespace');

    expect(PropertyNamespace::query()->where('name', 'app_switcher')->sole())
        ->readers->toBe([$planner->client_id])
        ->writers->toBe([$planner->client_id]);

    visit(envConsole('/user-properties'))->assertSee('app_switcher')->assertSee('Planner')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: 'user-properties-index');

    $phone = visit(envConsole('/user-properties/app_switcher'))->resize(390, 844);
    $phone->assertSee('Planner')->assertNoJavaScriptErrors()->screenshot(filename: 'user-properties-namespace-phone');
    expect($phone->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue('the namespace page is wider than a phone');
});

it('edits a person\'s document on their page', function (): void {
    installedDeployment();
    actAsEnvironmentAdminOfATenant();
    $user = app(Subjects::class)->create('ada@props.test', 'Ada Lovelace');
    app(PropertyNamespaces::class)->configure('app_switcher', [], []);

    $page = visit(envConsole('/users/'.$user->id.'?section=properties'));
    $page->assertSee('app_switcher')
        ->assertSee('preferences')
        ->fill('textarea[name=document] >> nth=0', '{"favourites": ["billing", "brain"]}')
        ->click('button:has-text("Save") >> nth=0')
        ->assertSee('Saved app_switcher.')
        ->assertSee('Version 1')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: 'user-properties-user');

    expect(PropertyDocument::query()->where('user_id', $user->id)->where('namespace', 'app_switcher')->sole()->data->favourites)->toBe(['billing', 'brain']);
});
