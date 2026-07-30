<?php

return [
    'accepted' => 'O campo :attribute deve ser aceito.',
    'after' => 'O campo :attribute deve ser posterior a :date.',
    'after_or_equal' => 'O campo :attribute deve ser igual ou posterior a :date.',
    'array' => 'O campo :attribute deve ser uma lista.',
    'between' => ['numeric' => 'O campo :attribute deve estar entre :min e :max.'],
    'confirmed' => 'A confirmação de :attribute não confere.',
    'date' => 'O campo :attribute deve ser uma data válida.',
    'date_format' => 'O campo :attribute deve seguir o formato :format.',
    'email' => 'Informe um e-mail válido.',
    'exists' => 'O valor selecionado para :attribute é inválido.',
    'file' => 'O campo :attribute deve ser um arquivo.',
    'image' => 'O campo :attribute deve ser uma imagem.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'max' => ['string' => 'O campo :attribute não pode ultrapassar :max caracteres.', 'file' => 'O arquivo não pode ultrapassar :max KB.'],
    'min' => ['string' => 'O campo :attribute deve ter ao menos :min caracteres.', 'numeric' => 'O campo :attribute deve ser no mínimo :min.'],
    'required' => 'O campo :attribute é obrigatório.',
    'required_if' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'Este :attribute já está em uso.',
    'uploaded' => 'Não foi possível enviar o arquivo.',
    'attributes' => [
        'name' => 'nome', 'email' => 'e-mail', 'password' => 'senha', 'cpf' => 'CPF', 'phone' => 'telefone',
        'clinic_name' => 'nome da clínica', 'room_id' => 'sala', 'period_starts_on' => 'data inicial',
        'period_ends_on' => 'data final', 'starts_at' => 'horário inicial', 'ends_at' => 'horário final',
    ],
];
