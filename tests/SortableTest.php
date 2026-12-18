<?php

namespace Spatie\EloquentSortable\Test;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\EloquentSortable\EloquentModelSortedEvent;

class SortableTest extends TestCase
{
    #[Test]
    public function it_sets_the_order_column_on_creation()
    {
        foreach (Dummy::all() as $dummy) {
            $this->assertEquals($dummy->name, $dummy->order_column);
        }
    }

    #[Test]
    public function it_can_get_the_highest_order_number()
    {
        $this->assertEquals(Dummy::all()->count(), (new Dummy())->getHighestOrderNumber());
    }

    #[Test]
    public function it_can_get_the_highest_order_number_with_trashed_models()
    {
        $this->setUpSoftDeletes();

        DummyWithSoftDeletes::first()->delete();

        $this->assertEquals(DummyWithSoftDeletes::withTrashed()->count(), (new DummyWithSoftDeletes())->getHighestOrderNumber());
    }

    #[Test]
    public function it_can_set_a_new_order()
    {

        Event::fake(EloquentModelSortedEvent::class);

        $newOrder = Collection::make(Dummy::all()->pluck('id'))->shuffle()->toArray();

        Dummy::setNewOrder($newOrder);

        foreach (Dummy::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->id);
        }

        Event::assertDispatched(EloquentModelSortedEvent::class, function (EloquentModelSortedEvent $event) {
            return $event->isFor(Dummy::class);
        });
    }

    #[Test]
    public function it_can_touch_timestamps_when_setting_a_new_order()
    {
        $this->setUpTimestamps();
        DummyWithTimestamps::query()->update(['updated_at' => now()]);
        $originalTimestamps = DummyWithTimestamps::all()->pluck('updated_at');

        $this->travelTo(now()->addMinute());

        config()->set('eloquent-sortable.ignore_timestamps', false);
        $newOrder = Collection::make(DummyWithTimestamps::all()->pluck('id'))->shuffle()->toArray();
        DummyWithTimestamps::setNewOrder($newOrder);

        foreach (DummyWithTimestamps::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertNotEquals($originalTimestamps[$i], $dummy->updated_at);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_without_touching_timestamps()
    {
        $this->setUpTimestamps();
        DummyWithTimestamps::query()->update(['updated_at' => now()]);
        $originalTimestamps = DummyWithTimestamps::all()->pluck('updated_at');

        $this->travelTo(now()->addMinute());

        config()->set('eloquent-sortable.ignore_timestamps', true);
        $newOrder = Collection::make(DummyWithTimestamps::all()->pluck('id'))->shuffle()->toArray();
        DummyWithTimestamps::setNewOrder($newOrder);

        foreach (DummyWithTimestamps::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($originalTimestamps[$i], $dummy->updated_at);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_by_custom_column()
    {
        $newOrder = Collection::make(Dummy::all()->pluck('custom_column_sort'))->shuffle()->toArray();

        Dummy::setNewOrderByCustomColumn('custom_column_sort', $newOrder);

        foreach (Dummy::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->custom_column_sort);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_from_collection()
    {
        $newOrder = Collection::make(Dummy::all()->pluck('id'))->shuffle();

        Dummy::setNewOrder($newOrder);

        foreach (Dummy::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->id);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_by_custom_column_from_collection()
    {
        $newOrder = Collection::make(Dummy::all()->pluck('custom_column_sort'))->shuffle();

        Dummy::setNewOrderByCustomColumn('custom_column_sort', $newOrder);

        foreach (Dummy::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->custom_column_sort);
        }
    }

    #[Test]
    public function it_can_set_new_order_without_global_scopes_models()
    {
        $this->setUpIsActiveFieldForGlobalScope();

        $newOrder = Collection::make(Dummy::all()->pluck('id'))->shuffle()->toArray();

        DummyWithGlobalScope::setNewOrder($newOrder, 1, null, function ($query) {
            $query->withoutGlobalScope('ActiveScope');
        });

        foreach (Dummy::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->id);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_with_trashed_models()
    {
        $this->setUpSoftDeletes();

        $dummies = DummyWithSoftDeletes::all();

        $dummies->random()->delete();

        $newOrder = Collection::make($dummies->pluck('id'))->shuffle();

        DummyWithSoftDeletes::setNewOrder($newOrder);

        foreach (DummyWithSoftDeletes::withTrashed()->orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->id);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_by_custom_column_with_trashed_models()
    {
        $this->setUpSoftDeletes();

        $dummies = DummyWithSoftDeletes::all();

        $dummies->random()->delete();

        $newOrder = Collection::make($dummies->pluck('custom_column_sort'))->shuffle();

        DummyWithSoftDeletes::setNewOrderByCustomColumn('custom_column_sort', $newOrder);

        foreach (DummyWithSoftDeletes::withTrashed()->orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->custom_column_sort);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_without_trashed_models()
    {
        $this->setUpSoftDeletes();

        DummyWithSoftDeletes::first()->delete();

        $newOrder = Collection::make(DummyWithSoftDeletes::pluck('id'))->shuffle();

        DummyWithSoftDeletes::setNewOrder($newOrder);

        foreach (DummyWithSoftDeletes::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->id);
        }
    }

    #[Test]
    public function it_can_set_a_new_order_by_custom_column_without_trashed_models()
    {
        $this->setUpSoftDeletes();

        DummyWithSoftDeletes::first()->delete();

        $newOrder = Collection::make(DummyWithSoftDeletes::pluck('custom_column_sort'))->shuffle();

        DummyWithSoftDeletes::setNewOrderByCustomColumn('custom_column_sort', $newOrder);

        foreach (DummyWithSoftDeletes::orderBy('order_column')->get() as $i => $dummy) {
            $this->assertEquals($newOrder[$i], $dummy->custom_column_sort);
        }
    }

    #[Test]
    public function it_will_determine_to_sort_when_creating_if_sortable_attribute_does_not_exist()
    {
        $model = new Dummy();

        $this->assertTrue($model->shouldSortWhenCreating());
    }

    #[Test]
    public function it_will_determine_to_sort_when_creating_if_sort_when_creating_setting_does_not_exist()
    {
        $model = new class () extends Dummy {
            public $sortable = [];
        };

        $this->assertTrue($model->shouldSortWhenCreating());
    }

    #[Test]
    public function it_will_respect_the_sort_when_creating_setting()
    {
        $model = new class () extends Dummy {
            public $sortable = ['sort_when_creating' => true];
        };

        $this->assertTrue($model->shouldSortWhenCreating());

        $model = new class () extends Dummy {
            public $sortable = ['sort_when_creating' => false];
        };
        $this->assertFalse($model->shouldSortWhenCreating());
    }

    #[Test]
    public function it_provides_an_ordered_trait()
    {
        $i = 1;

        foreach (Dummy::ordered()->get()->pluck('order_column') as $order) {
            $this->assertEquals($i++, $order);
        }
    }

    #[Test]
    public function it_can_move_after()
    {
        $firstModel = Dummy::find(3);
        $secondModel = Dummy::find(4);
        $newModel = Dummy::create(['name' => 'New dummy', 'custom_column_sort' => rand()]);

        $newModel->moveAfter($firstModel);

        $newModel->refresh();
        $secondModel->refresh();

        $this->assertEquals($newModel->order_column, 4);
        $this->assertEquals($secondModel->order_column, 5);
    }

    #[Test]
    public function it_can_move_before()
    {
        $firstModel = Dummy::find(4);
        $newModel = Dummy::create(['name' => 'New dummy', 'custom_column_sort' => rand()]);

        $newModel->moveBefore($firstModel);

        $firstModel->refresh();
        $newModel->refresh();

        $this->assertEquals($newModel->order_column, 4);
        $this->assertEquals($firstModel->order_column, 5);
    }

    #[Test]
    public function it_can_move_the_order_down()
    {
        $firstModel = Dummy::find(3);
        $secondModel = Dummy::find(4);

        $this->assertEquals($firstModel->order_column, 3);
        $this->assertEquals($secondModel->order_column, 4);

        $this->assertNotFalse($firstModel->moveOrderDown());

        $firstModel = Dummy::find(3);
        $secondModel = Dummy::find(4);

        $this->assertEquals($firstModel->order_column, 4);
        $this->assertEquals($secondModel->order_column, 3);
    }

    #[Test]
    public function it_will_not_fail_when_it_cant_move_the_order_down()
    {
        $lastModel = Dummy::all()->last();

        $this->assertEquals($lastModel->order_column, 20);
        $this->assertEquals($lastModel, $lastModel->moveOrderDown());
    }

    #[Test]
    public function it_can_move_the_order_up()
    {
        $firstModel = Dummy::find(3);
        $secondModel = Dummy::find(4);

        $this->assertEquals($firstModel->order_column, 3);
        $this->assertEquals($secondModel->order_column, 4);

        $this->assertNotFalse($secondModel->moveOrderUp());

        $firstModel = Dummy::find(3);
        $secondModel = Dummy::find(4);

        $this->assertEquals($firstModel->order_column, 4);
        $this->assertEquals($secondModel->order_column, 3);
    }

    #[Test]
    public function it_will_not_break_when_it_cant_move_the_order_up()
    {
        $lastModel = Dummy::first();

        $this->assertEquals($lastModel->order_column, 1);
        $this->assertEquals($lastModel, $lastModel->moveOrderUp());
    }

    #[Test]
    public function it_can_swap_the_position_of_two_given_models()
    {
        $firstModel = Dummy::find(3);
        $secondModel = Dummy::find(4);

        $this->assertEquals($firstModel->order_column, 3);
        $this->assertEquals($secondModel->order_column, 4);

        Dummy::swapOrder($firstModel, $secondModel);

        $this->assertEquals($firstModel->order_column, 4);
        $this->assertEquals($secondModel->order_column, 3);
    }

    #[Test]
    public function it_can_swap_itself_with_another_model()
    {
        $firstModel = Dummy::find(3);
        $secondModel = Dummy::find(4);

        $this->assertEquals($firstModel->order_column, 3);
        $this->assertEquals($secondModel->order_column, 4);

        $firstModel->swapOrderWithModel($secondModel);

        $this->assertEquals($firstModel->order_column, 4);
        $this->assertEquals($secondModel->order_column, 3);
    }

    #[Test]
    public function it_can_move_a_model_to_the_first_place()
    {
        $position = 3;

        $oldModels = Dummy::whereNot('id', $position)->get();

        $model = Dummy::find($position);

        $this->assertEquals(3, $model->order_column);

        $model = $model->moveToStart();

        $this->assertEquals(1, $model->order_column);

        $oldModels = $oldModels->pluck('order_column', 'id');
        $newModels = Dummy::whereNot('id', $position)->get()->pluck('order_column', 'id');

        foreach ($oldModels as $key => $oldModel) {
            $this->assertEquals($oldModel + 1, $newModels[$key]);
        }
    }

    #[Test]
    public function it_can_move_a_model_to_the_last_place()
    {
        $position = 3;

        $oldModels = Dummy::whereNot('id', $position)->get();

        $model = Dummy::find($position);

        $this->assertNotEquals(20, $model->order_column);

        $model = $model->moveToEnd();

        $this->assertEquals(20, $model->order_column);

        $oldModels = $oldModels->pluck('order_column', 'id');

        $newModels = Dummy::whereNot('id', $position)->get()->pluck('order_column', 'id');

        foreach ($oldModels as $key => $order) {
            if ($order > $position) {
                $this->assertEquals($order - 1, $newModels[$key]);
            } else {
                $this->assertEquals($order, $newModels[$key]);
            }
        }
    }

    #[Test]
    public function it_can_use_config_properties()
    {
        config([
        'eloquent-sortable.order_column_name' => 'order_column',
        'eloquent-sortable.sort_when_creating' => true,
      ]);

        $model = new class () extends Dummy {
            public $sortable = [];
        };

        $this->assertEquals(config('eloquent-sortable.order_column_name'), $model->determineOrderColumnName());
        $this->assertEquals(config('eloquent-sortable.sort_when_creating'), $model->shouldSortWhenCreating());
    }

    #[Test]
    public function it_can_override_config_properties()
    {
        $model = new class () extends Dummy {
            public $sortable = [
            'order_column_name' => 'my_custom_order_column',
            'sort_when_creating' => false,
          ];
        };

        $this->assertEquals($model->determineOrderColumnName(), 'my_custom_order_column');
        $this->assertFalse($model->shouldSortWhenCreating());
    }

    #[Test]
    public function it_can_tell_if_element_is_first_in_order()
    {
        $model = (new Dummy())->buildSortQuery()->get();
        $this->assertTrue($model[0]->isFirstInOrder());
        $this->assertFalse($model[1]->isFirstInOrder());
    }

    #[Test]
    public function it_can_tell_if_element_is_last_in_order()
    {
        $model = (new Dummy())->buildSortQuery()->get();
        $this->assertTrue($model[$model->count() - 1]->isLastInOrder());
        $this->assertFalse($model[$model->count() - 2]->isLastInOrder());
    }

    #[Test]
    public function it_creates_a_column_with_the_default_name()
    {
        Schema::create('temp', function (Blueprint $table) {
            $table->sortable();
        });

        $this->assertSame('integer', Schema::getColumnType('temp', 'order_column'));
    }

    #[Test]
    public function it_creates_a_column_with_a_custom_name()
    {
        config()->set('eloquent-sortable.order_column_name', 'sort_me');

        Schema::create('temp', function (Blueprint $table) {
            $table->sortable();
        });

        $this->assertSame('integer', Schema::getColumnType('temp', 'sort_me'));
    }

    #[Test]
    public function it_returns_a_column_definition_that_accepts_modifiers()
    {
        Schema::create('temp', function (Blueprint $table) {
            $table->sortable()->nullable();
        });

        $column = collect(Schema::getColumns('temp'))->firstWhere('name', 'order_column');

        $this->assertTrue($column['nullable']);
    }

    /** @return array<string, array{string, string}> */
    public static function sortingLocations(): array
    {
        return [
            'runtime connection' => ['other', 'dummies'],
            'runtime table' => ['sqlite', 'other_dummies'],
            'runtime connection and table' => ['other', 'other_dummies'],
        ];
    }

    #[Test]
    #[DataProvider('sortingLocations')]
    public function it_uses_the_connection_and_table_of_the_model_when_sorting(string $connection, string $table)
    {
        config()->set('database.connections.other', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        Schema::connection($connection)->create($table, function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('custom_column_sort');
            $table->sortable();
        });

        $first = (new Dummy())->setConnection($connection)->setTable($table);
        $first->fill(['name' => 'first', 'custom_column_sort' => 'a'])->save();

        $second = (new Dummy())->setConnection($connection)->setTable($table);
        $second->fill(['name' => 'second', 'custom_column_sort' => 'b'])->save();

        $this->assertEquals(1, $first->order_column);
        $this->assertEquals(2, $second->order_column);

        $first->moveOrderDown();

        $this->assertEquals(['second', 'first'], $first->newQuery()->ordered()->pluck('name')->all());
        $this->assertEquals(range(1, 20), Dummy::ordered()->pluck('order_column')->all());
    }
}
