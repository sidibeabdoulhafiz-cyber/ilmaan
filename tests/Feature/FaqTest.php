<?php

use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

it('shows no questions block while none is written', function () {
    $this->get('/creative')->assertOk()->assertDontSee('FAQPage')->assertDontSee('id="questions"', false);
});

it('lets the entity manager write questions, shown with their search data and a search box', function () {
    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($manager, 'staff');

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm([
            'faq.title' => 'Vos questions',
            'faq.items' => [
                ['question' => 'Combien de temps pour un logo ?', 'answer' => 'Comptez une à deux semaines selon le pack.'],
                ['question' => 'Puis-je payer en plusieurs fois ?', 'answer' => 'Oui : un acompte puis le solde à la livraison.'],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/creative')->assertOk()
        ->assertSee('Vos questions')->assertSeeInOrder(['Combien de temps pour un logo ?', 'Puis-je payer en plusieurs fois ?'])
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('"acceptedAnswer":{"@type":"Answer","text":"Oui : un acompte puis le solde à la livraison."}', false)
        ->assertSee('data-faq-search', false)->assertSee('Posez-nous la question');

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm(['faq.items' => [['question' => 'Sans réponse ?', 'answer' => '']]])
        ->call('save')
        ->assertHasFormErrors(['faq.items.0.answer']);
});

it('ignores incomplete questions saved by other means', function () {
    AppSetting::create(['entity_id' => $this->creative->id, 'group' => 'entity', 'key' => 'faq', 'value' => ['items' => [['question' => 'Seule', 'answer' => '']]]]);

    $this->get('/creative')->assertOk()->assertDontSee('FAQPage');
});
