<?php

declare(strict_types=1);

namespace Bcs\Rest;

final class PayloadValidator
{
    /**
     * @return array{ok: bool, errors: list<string>, data: array}
     */
    public function configuration(array $payload, array $catalog): array
    {
        $errors = [];
        $data = ['product_id' => 0, 'quantity' => 1, 'options' => []];

        if (isset($payload['product_id'])) {
            if (!is_numeric($payload['product_id']) || (int) $payload['product_id'] < 0) {
                $errors[] = 'product_id must be a positive integer.';
            } else {
                $data['product_id'] = (int) $payload['product_id'];
            }
        }

        if (isset($payload['quantity'])) {
            $qty = $payload['quantity'];
            if (is_string($qty) && ctype_digit($qty)) {
                $qty = (int) $qty;
            }
            if (!is_int($qty) || $qty < 1 || $qty > 10000) {
                $errors[] = 'quantity must be an integer between 1 and 10000.';
            } else {
                $data['quantity'] = $qty;
            }
        }

        $options = $payload['options'] ?? [];
        if (!is_array($options)) {
            $errors[] = 'options must be an object.';
            $options = [];
        }

        $groups = [];
        foreach ($catalog['groups'] as $group) {
            $groups[$group['id']] = $group;
        }

        foreach ($options as $groupId => $value) {
            $groupId = (string) $groupId;
            if (!isset($groups[$groupId])) {
                $errors[] = sprintf('Unknown option group "%s".', $groupId);
                continue;
            }
            $group = $groups[$groupId];
            $known = array_column($group['choices'], 'id');

            if ($group['type'] === 'multi') {
                if (!is_array($value)) {
                    $errors[] = sprintf('"%s" expects a list of choices.', $groupId);
                    continue;
                }
                $clean = [];
                foreach ($value as $choiceId) {
                    if (!is_string($choiceId) || !in_array($choiceId, $known, true)) {
                        $errors[] = sprintf('Unknown choice in "%s".', $groupId);
                        continue;
                    }
                    $clean[] = $choiceId;
                }
                $data['options'][$groupId] = array_values(array_unique($clean));
                continue;
            }

            if (!is_string($value) || !in_array($value, $known, true)) {
                $errors[] = sprintf('Unknown choice for "%s".', $groupId);
                continue;
            }
            $data['options'][$groupId] = $value;
        }

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
    }

    /**
     * @return array{ok: bool, errors: list<string>, data: array}
     */
    public function quoteRequest(array $payload, array $catalog): array
    {
        $result = $this->configuration($payload, $catalog);
        $customer = is_array($payload['customer'] ?? null) ? $payload['customer'] : [];

        $email = sanitize_email((string) ($customer['email'] ?? ''));
        if ($email === '' || !is_email($email)) {
            $result['errors'][] = 'A valid customer email is required.';
        }

        $name = sanitize_text_field((string) ($customer['name'] ?? ''));
        if ($name === '') {
            $result['errors'][] = 'Customer name is required.';
        }

        $items = $payload['items'] ?? null;
        $cleanItems = [];
        if ($items !== null) {
            if (!is_array($items) || count($items) > 50) {
                $result['errors'][] = 'items must be a list of at most 50 configurations.';
            } else {
                foreach ($items as $index => $item) {
                    if (!is_array($item)) {
                        $result['errors'][] = sprintf('Item %d is not valid.', $index + 1);
                        continue;
                    }
                    $check = $this->configuration($item, $catalog);
                    if (!$check['ok']) {
                        foreach ($check['errors'] as $error) {
                            $result['errors'][] = sprintf('Item %d: %s', $index + 1, $error);
                        }
                    }
                    $cleanItems[] = $check['data'];
                }
            }
        }

        $result['data']['customer'] = [
            'name'    => $name,
            'email'   => $email,
            'company' => sanitize_text_field((string) ($customer['company'] ?? '')),
            'phone'   => preg_replace('/[^0-9+()\-\s]/', '', (string) ($customer['phone'] ?? '')) ?? '',
            'notes'   => sanitize_textarea_field((string) ($customer['notes'] ?? '')),
        ];
        $result['data']['items'] = $cleanItems;
        $result['ok'] = $result['errors'] === [];

        return $result;
    }
}
