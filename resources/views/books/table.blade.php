<div class="scroll">
    <table>
        <thead><tr><th>Judul</th><th>Penulis</th><th class="num">Terbit</th><th>Terakhir sinkron</th></tr></thead>
        <tbody>
        @foreach ($books as $book)
            <tr>
                <td><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a></td>
                <td>{{ $book->author_name ?? 'Tidak diketahui' }}</td>
                <td class="num">{{ $book->first_publish_year ?? '–' }}</td>
                <td class="nowrap">{{ $book->synced_at?->format('d/m/Y H:i:s') ?? 'Buku lokal' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
