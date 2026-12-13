<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_create_a_category_with_icon_and_color(): void
    {
        $this->actingAs($this->user)->post(route('categories.store'), [
            'name' => 'Coffee', 'type' => 'expense', 'icon' => 'coffee', 'color' => '#ea580c',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', ['user_id' => $this->user->id, 'name' => 'Coffee', 'type' => 'expense', 'icon' => 'coffee', 'color' => '#ea580c']);
    }

    public function test_name_is_unique_per_user_and_type(): void
    {
        Category::factory()->expense()->for($this->user)->create(['name' => 'Coffee']);
        Category::factory()->expense()->create(['name' => 'Gifts']); // another user's category

        $this->actingAs($this->user);
        $this->post(route('categories.store'), ['name' => 'Coffee', 'type' => 'expense', 'icon' => 'coffee', 'color' => '#ea580c'])
            ->assertSessionHasErrors('name');
        $this->post(route('categories.store'), ['name' => 'Coffee', 'type' => 'income', 'icon' => 'coffee', 'color' => '#ea580c'])
            ->assertSessionHasNoErrors();
        $this->post(route('categories.store'), ['name' => 'Gifts', 'type' => 'expense', 'icon' => 'gift', 'color' => '#ea580c'])
            ->assertSessionHasNoErrors();
    }

    public function test_icon_and_color_are_validated(): void
    {
        $this->actingAs($this->user)->post(route('categories.store'), [
            'name' => 'X', 'type' => 'expense', 'icon' => '<script>', 'color' => 'red; background:url(x)',
        ])->assertSessionHasErrors(['icon', 'color']);
    }

    public function test_type_cannot_change_after_creation(): void
    {
        $category = Category::factory()->expense()->for($this->user)->create();

        $this->actingAs($this->user)->put(route('categories.update', $category), [
            'name' => 'Renamed', 'type' => 'income', 'icon' => 'gift', 'color' => '#2563eb',
        ])->assertSessionHasErrors('type');

        $this->actingAs($this->user)->put(route('categories.update', $category), [
            'name' => 'Renamed', 'icon' => 'gift', 'color' => '#2563eb',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $category->fresh()->name);
        $this->assertSame('expense', $category->fresh()->type->value);
    }

    public function test_unused_category_can_be_deleted(): void
    {
        $category = Category::factory()->for($this->user)->create();

        $this->actingAs($this->user)->delete(route('categories.destroy', $category))->assertRedirect(route('categories.index'));

        $this->assertModelMissing($category);
    }

    public function test_category_in_use_needs_a_replacement_before_deletion(): void
    {
        $food = Category::factory()->expense()->for($this->user)->create();
        $transaction = Transaction::factory()->forCategory($food)->create();

        $this->actingAs($this->user)->delete(route('categories.destroy', $food))->assertSessionHasErrors('replacement_id');

        $this->assertModelExists($food);
        $this->assertSame($food->id, $transaction->fresh()->category_id);
    }

    public function test_deleting_moves_transactions_including_soft_deleted_ones(): void
    {
        $food = Category::factory()->expense()->for($this->user)->create();
        $groceries = Category::factory()->expense()->for($this->user)->create();
        $active = Transaction::factory()->forCategory($food)->create();
        $trashed = Transaction::factory()->forCategory($food)->create();
        $trashed->delete();
        Budget::factory()->create(['category_id' => $food->id]);

        $this->actingAs($this->user)
            ->delete(route('categories.destroy', $food), ['replacement_id' => $groceries->id])
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($food);
        $this->assertSame($groceries->id, $active->fresh()->category_id);
        $this->assertSame($groceries->id, Transaction::withTrashed()->find($trashed->id)->category_id);
        $this->assertDatabaseCount('budgets', 0);
    }

    public function test_replacement_must_be_own_category_of_the_same_type(): void
    {
        $food = Category::factory()->expense()->for($this->user)->create();
        Transaction::factory()->forCategory($food)->create();
        $salary = Category::factory()->income()->for($this->user)->create();
        $foreign = Category::factory()->expense()->create();

        $this->actingAs($this->user);
        $this->delete(route('categories.destroy', $food), ['replacement_id' => $salary->id])->assertSessionHasErrors('replacement_id');
        $this->delete(route('categories.destroy', $food), ['replacement_id' => $foreign->id])->assertSessionHasErrors('replacement_id');
        $this->delete(route('categories.destroy', $food), ['replacement_id' => $food->id])->assertSessionHasErrors('replacement_id');

        $this->assertModelExists($food);
    }
}
