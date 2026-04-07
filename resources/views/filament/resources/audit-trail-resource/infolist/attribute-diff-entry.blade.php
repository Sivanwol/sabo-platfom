@php
$state = $getState();
$old = is_array($state) ? ($state['old'] ?? []) : (method_exists($state, 'get') ? $state->get('old', []) : []);
$new = is_array($state) ? ($state['new'] ?? []) : (method_exists($state, 'get') ? $state->get('new', []) : []);
$customProperties = is_array($state) ? array_diff_key($state, ['old' => true, 'new' => true]) : [];
if (method_exists($state, 'except')) {
    $customProperties = $state->except(['old', 'new'])->toArray();
}
$hasDiff = ! empty($old) || ! empty($new);
$allKeys = collect(array_keys($old))->merge(array_keys($new))->unique()->sort()->values();
@endphp

<div class="space-y-4">
    @if($hasDiff)
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                        <th class="px-4 py-2.5 text-left font-medium text-gray-600 dark:text-gray-300">
                            {{ __('backoffice.audit_trail.diff.attribute') }}
                        </th>
                        <th class="px-4 py-2.5 text-left font-medium text-gray-600 dark:text-gray-300">
                            {{ __('backoffice.audit_trail.diff.old_value') }}
                        </th>
                        <th class="px-4 py-2.5 text-left font-medium text-gray-600 dark:text-gray-300">
                            {{ __('backoffice.audit_trail.diff.new_value') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($allKeys as $key)
                        @php
                        $oldVal = $old[$key] ?? null;
                        $newVal = $new[$key] ?? null;
                        $changed = (string) $oldVal !== (string) $newVal;
                        $added = ! array_key_exists($key, $old);
                        $removed = ! array_key_exists($key, $new);
                        @endphp
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800 dark:text-gray-200">
                                {{ $key }}
                            </td>
                            <td class="px-4 py-2 @if($removed) text-red-600 line-through dark:text-red-400 @elseif($changed) text-red-600 dark:text-red-400 @else text-gray-400 dark:text-gray-500 @endif">
                                @if($removed)
                                    —
                                @else
                                    {{ is_bool($oldVal) ? ($oldVal ? 'true' : 'false') : ($oldVal ?? '—') }}
                                @endif
                            </td>
                            <td class="px-4 py-2 @if($added) text-green-600 font-semibold dark:text-green-400 @elseif($changed) text-green-600 font-semibold dark:text-green-400 @else text-gray-400 dark:text-gray-500 @endif">
                                @if($added && $newVal === null)
                                    —
                                @else
                                    {{ is_bool($newVal) ? ($newVal ? 'true' : 'false') : ($newVal ?? '—') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif(! empty($customProperties))
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                        <th class="px-4 py-2.5 text-left font-medium text-gray-600 dark:text-gray-300">
                            {{ __('backoffice.audit_trail.diff.attribute') }}
                        </th>
                        <th class="px-4 py-2.5 text-left font-medium text-gray-600 dark:text-gray-300">
                            {{ __('backoffice.audit_trail.diff.new_value') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($customProperties as $key => $value)
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800 dark:text-gray-200">
                                {{ $key }}
                            </td>
                            <td class="px-4 py-2 text-gray-600 dark:text-gray-400">
                                @if(is_array($value))
                                    <pre class="text-xs">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @elseif(is_bool($value))
                                    {{ $value ? 'true' : 'false' }}
                                @else
                                    {{ $value ?? '—' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">
            {{ __('backoffice.audit_trail.diff.no_changes') }}
        </p>
    @endif
</div>
