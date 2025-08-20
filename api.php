<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Author;
use App\Models\Book;
use Illuminate\Validation\Rule;

// Listar todos os autores
Route::get('/authors', function () {
    return Author::all();
});

// Criar autor
Route::post('/authors', function (Request $request) {
    $data = $request->validate([
        'nome' => ['required', 'string', 'min:2', 'max:255'],
        'bio' => ['nullable', 'string', 'max:1000'],
    ]);

    $author = Author::create($data);
    return response()->json($author, 201);
});

// Mostrar autor específico
Route::get('/authors/{id}', function ($id) {
    $author = Author::find($id);
    if (!$author) {
        return response()->json(['message' => 'Autor não encontrado'], 404);
    }
    return response()->json($author, 200);
});

// Atualizar autor
Route::match(['put', 'patch'], '/authors/{id}', function (Request $request, $id) {
    $author = Author::find($id);
    if (!$author) {
        return response()->json(['message' => 'Autor não encontrado'], 404);
    }

    $data = $request->validate([
        'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
        // outros campos se houver
    ]);

    $author->update($data);
    return response()->json($author, 200);
});

// Deletar autor - regra: não excluir se tiver livros
Route::delete('/authors/{id}', function ($id) {
    $author = Author::find($id);
    if (!$author) {
        return response()->json(['message' => 'Autor não encontrado'], 404);
    }

    if ($author->books()->count() > 0) {
        return response()->json([
            'message' => 'Não é possível excluir autor que possui livros associados.'
        ], 409);
    }

    $author->delete();
    return response()->noContent(); // 204
});

// Livros do autor específico
Route::get('/authors/{id}/books', function ($id) {
    $author = Author::with('books')->find($id);
    if (!$author) {
        return response()->json(['message' => 'Autor não encontrado'], 404);
    }

    return response()->json($author->books, 200);
});

// Listar todos os livros
Route::get('/books', function () {
    return Book::all();
});

// Criar livro - regra: não duplicar título + autor
Route::post('/books', function (Request $request) {
    // Validar dados básicos (incluindo autor_id obrigatório)
    $data = $request->validate([
        'titulo' => ['required', 'string', 'max:255'],
        'autor_id' => ['required', 'integer'],  // aqui não usamos exists para customizar depois
        'ano_publicacao' => ['required', 'integer'],
        // outros campos como genero, paginas, disponivel etc.
    ]);

    // Verificar se o autor_id existe manualmente para retornar 404
    $author = Author::find($data['autor_id']);
    if (!$author) {
        return response()->json(['message' => 'Autor não encontrado'], 404);
    }

    // Verificar duplicidade
    $exists = Book::where('titulo', $data['titulo'])
                  ->where('autor_id', $data['autor_id'])
                  ->exists();

    if ($exists) {
        return response()->json([
            'message' => 'Já existe um livro com este título para este autor.'
        ], 409);
    }

    $book = Book::create($data);
    return response()->json($book, 201);
});


// Mostrar livro específico
Route::get('/books/{id}', function ($id) {
    $book = Book::find($id);
    if (!$book) {
        return response()->json(['message' => 'Livro não encontrado'], 404);
    }
    return response()->json($book, 200);
});

// Atualizar livro - verificar duplicidade se mudar titulo ou autor
Route::match(['put', 'patch'], '/books/{id}', function (Request $request, $id) {
    $book = Book::find($id);
    if (!$book) {
        return response()->json(['message' => 'Livro não encontrado'], 404);
    }

    $data = $request->validate([
        'titulo' => ['sometimes', 'required', 'string', 'max:255'],
        'autor_id' => ['sometimes', 'required', 'exists:authors,id'],
        'ano_publicacao' => ['sometimes', 'required', 'integer'],
        // outros campos aqui
    ]);

    $newtitulo = $data['titulo'] ?? $book->titulo;
    $newAuthorId = $data['autor_id'] ?? $book->autor_id;

    $isDuplicate = Book::where('titulo', $newtitulo)
        ->where('autor_id', $newAuthorId)
        ->where('id', '!=', $book->id)
        ->exists();

    if ($isDuplicate) {
        return response()->json([
            'message' => 'Já existe um livro com este título para este autor.'
        ], 409);
    }

    $book->update($data);
    return response()->json($book, 200);
});

// Deletar livro
Route::delete('/books/{id}', function ($id) {
    $book = Book::find($id);
    if (!$book) {
        return response()->json(['message' => 'Livro não encontrado'], 404);
    }

    $book->delete();
    return response()->noContent(); // 204
});
