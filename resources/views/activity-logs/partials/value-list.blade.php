@if (empty($values))
    <p class="activity-no-values">No values available.</p>
@else
    <dl class="activity-value-list">
        @foreach ($values as $key => $value)
            @php
                $label = is_numeric($key)
                    ? 'Item ' . ((int) $key + 1)
                    : ucwords(str_replace(['_', '-'], ' ', (string) $key));
            @endphp

            <div class="activity-value-item">
                <dt>{{ $label }}</dt>
                <dd>
                    @if (is_array($value))
                        @include('activity-logs.partials.value-list', ['values' => $value])
                    @elseif (is_bool($value))
                        {{ $value ? 'Active' : 'Inactive' }}
                    @elseif (is_null($value) || $value === '')
                        <span class="activity-muted">N/A</span>
                    @else
                        {{ $value }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
@endif
