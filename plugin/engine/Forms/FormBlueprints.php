<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * Optional starting points for a new form.
 *
 * A blueprint is only a set of initial values: it produces an ordinary,
 * fully editable form with no special type, no locked fields and no behaviour
 * that a form built from scratch could not have. Nothing downstream ever asks
 * which blueprint a form came from.
 */
final class FormBlueprints
{
    /** @return list<array{key: string, name: string, description: string, field_count: int, step_count: int}> */
    public static function catalog(): array
    {
        $catalog = [];
        foreach (self::definitions() as $key => $definition) {
            $schema = FormSchema::fromArray($definition['schema']);
            $catalog[] = [
                'key' => $key,
                'name' => $definition['name'],
                'description' => $definition['description'],
                'field_count' => count($schema->fields()),
                'step_count' => count($schema->steps),
            ];
        }

        return $catalog;
    }

    /**
     * @return array{schema: array<string, mixed>, settings: array<string, mixed>, actions: list<array<string, mixed>>}
     */
    public static function seed(string $key): array
    {
        $definitions = self::definitions();
        $definition = $definitions[$key] ?? $definitions['blank'];

        return [
            'schema' => $definition['schema'],
            'settings' => $definition['settings'],
            'actions' => $definition['actions'],
        ];
    }

    /**
     * @return array<string, array{name: string, description: string, schema: array<string, mixed>, settings: array<string, mixed>, actions: list<array<string, mixed>>}>
     */
    private static function definitions(): array
    {
        $storeOnly = [['type' => FormAction::TYPE_STORE, 'label' => \NCanvas\t('web.forms.catalog.action.store.label')]];

        return [
            'blank' => [
                'name' => \NCanvas\t('web.blueprints.blank.name'),
                'description' => \NCanvas\t('web.blueprints.blank.description'),
                'schema' => ['version' => 1, 'steps' => [self::step('step_1', \NCanvas\t('web.blueprints.blank.step'), [])]],
                'settings' => [],
                'actions' => $storeOnly,
            ],
            'enquiry' => [
                'name' => \NCanvas\t('web.blueprints.enquiry.name'),
                'description' => \NCanvas\t('web.blueprints.enquiry.description'),
                'schema' => ['version' => 1, 'steps' => [self::step('step_1', \NCanvas\t('web.blueprints.enquiry.step'), [
                    self::field('name', FieldType::Text, \NCanvas\t('web.blueprints.field.name'), ['required' => true, 'accessibility' => ['autocomplete' => 'name'], 'layout' => ['width' => 'half']]),
                    self::field('email', FieldType::Email, \NCanvas\t('web.blueprints.field.email'), ['required' => true, 'accessibility' => ['autocomplete' => 'email'], 'layout' => ['width' => 'half']]),
                    self::field('message', FieldType::Textarea, \NCanvas\t('web.blueprints.field.message'), ['required' => true, 'validation' => ['min_length' => 10, 'max_length' => 4000], 'layout' => ['rows' => 5]]),
                ])]],
                'settings' => ['success' => ['mode' => 'message', 'heading' => \NCanvas\t('web.blueprints.enquiry.success_heading'), 'message' => \NCanvas\t('web.blueprints.enquiry.success_message')]],
                'actions' => $storeOnly,
            ],
            'signup' => [
                'name' => \NCanvas\t('web.blueprints.signup.name'),
                'description' => \NCanvas\t('web.blueprints.signup.description'),
                'schema' => ['version' => 1, 'steps' => [self::step('step_1', \NCanvas\t('web.blueprints.signup.step'), [
                    self::field('email', FieldType::Email, \NCanvas\t('web.blueprints.field.email'), ['required' => true, 'accessibility' => ['autocomplete' => 'email']]),
                    self::field('consent', FieldType::Checkbox, \NCanvas\t('web.blueprints.signup.consent'), ['required' => true]),
                ])]],
                'settings' => ['submit_label' => \NCanvas\t('web.blueprints.signup.submit'), 'success' => ['mode' => 'message', 'message' => \NCanvas\t('web.blueprints.signup.success_message')]],
                'actions' => $storeOnly,
            ],
            'multi_step' => [
                'name' => \NCanvas\t('web.blueprints.multi_step.name'),
                'description' => \NCanvas\t('web.blueprints.multi_step.description'),
                'schema' => ['version' => 1, 'steps' => [
                    self::step('step_1', \NCanvas\t('web.blueprints.multi_step.step_1'), [
                        self::field('name', FieldType::Text, \NCanvas\t('web.blueprints.field.name'), ['required' => true, 'accessibility' => ['autocomplete' => 'name']]),
                        self::field('enquiry_type', FieldType::Radio, \NCanvas\t('web.blueprints.multi_step.enquiry_type'), [
                            'required' => true,
                            'options' => [
                                ['value' => 'general', 'label' => \NCanvas\t('web.blueprints.multi_step.option_general')],
                                ['value' => 'detailed', 'label' => \NCanvas\t('web.blueprints.multi_step.option_detailed')],
                            ],
                        ]),
                    ], [
                        'rules' => [[
                            'target' => 'step_3',
                            'condition' => ['operator' => 'all', 'conditions' => [['field' => 'enquiry_type', 'operator' => 'equals', 'value' => 'general']]],
                        ]],
                        'default' => 'step_2',
                    ]),
                    self::step('step_2', \NCanvas\t('web.blueprints.multi_step.step_2'), [
                        self::field('details', FieldType::Textarea, \NCanvas\t('web.blueprints.multi_step.details'), ['required' => true, 'layout' => ['rows' => 5]]),
                    ]),
                    self::step('step_3', \NCanvas\t('web.blueprints.multi_step.step_3'), [
                        self::field('email', FieldType::Email, \NCanvas\t('web.blueprints.field.email'), ['required' => true, 'accessibility' => ['autocomplete' => 'email']]),
                    ]),
                ]],
                'settings' => ['steps' => ['indicator' => 'titles'], 'success' => ['mode' => 'message', 'message' => \NCanvas\t('web.blueprints.multi_step.success_message')]],
                'actions' => $storeOnly,
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $fields
     * @param array<string, mixed>|null $next
     * @return array<string, mixed>
     */
    private static function step(string $id, string $title, array $fields, ?array $next = null): array
    {
        return [
            'id' => $id,
            'key' => $id,
            'title' => $title,
            'fields' => $fields,
            'next' => $next ?? ['rules' => [], 'default' => null],
        ];
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private static function field(string $key, FieldType $type, string $label, array $extra = []): array
    {
        return ['id' => 'fld_' . $key, 'key' => $key, 'type' => $type->value, 'label' => $label, ...$extra];
    }
}
