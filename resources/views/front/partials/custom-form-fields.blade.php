<form action="{{ route('forms.store', $form->slug) }}" method="post" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
    @csrf
    <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
    @foreach($form->fieldDefinitions() as $field)
        <label class="block text-sm">{{ $field['label'] }}{{ $field['required'] ? ' *' : '' }}
            @if($field['type'] === 'textarea')
                <textarea name="{{ $field['name'] }}" rows="4" @required($field['required']) class="mt-1 w-full border rounded-lg px-3 py-2">{{ old($field['name']) }}</textarea>
            @elseif($field['type'] === 'select')
                <select name="{{ $field['name'] }}" @required($field['required']) class="mt-1 w-full border rounded-lg px-3 py-2">
                    <option value="">انتخاب کنید</option>
                    @foreach($field['options'] as $option)
                        <option value="{{ $option }}" @selected(old($field['name']) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            @elseif($field['type'] === 'checkbox')
                <input type="checkbox" name="{{ $field['name'] }}" value="1" @checked(old($field['name'])) class="mt-1">
            @else
                <input type="{{ $field['type'] }}" name="{{ $field['name'] }}" value="{{ old($field['name']) }}"
                       @required($field['required']) class="mt-1 w-full border rounded-lg px-3 py-2">
            @endif
            @error($field['name'])<span class="text-red-600 text-xs">{{ $message }}</span>@enderror
        </label>
    @endforeach
    <button class="btn-primary text-white px-6 py-3 rounded-lg">ارسال</button>
</form>
