@php($tab = $tab ?? '')
<div class="bg-white shadow-sm rounded-lg p-1 inline-flex text-sm">
    <a href="{{ route('education.students.index') }}" class="px-4 py-2 rounded-md {{ $tab === 'students' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100' }}">Students</a>
    <a href="{{ route('education.classes.index') }}" class="px-4 py-2 rounded-md {{ $tab === 'classes' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100' }}">Classes</a>
    <a href="{{ route('education.teachers.index') }}" class="px-4 py-2 rounded-md {{ $tab === 'teachers' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100' }}">Teachers</a>
</div>
