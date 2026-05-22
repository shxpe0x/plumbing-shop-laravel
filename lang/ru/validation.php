<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines (Russian)
    |--------------------------------------------------------------------------
    |
    | Используется при locale=ru. Строки взяты из стандартного файла Laravel
    | и переведены на русский. Для нестандартных правил, используемых в
    | проекте, добавлены свои сообщения там, где они полезны для UX.
    |
    */

    'accepted'             => 'Поле «:attribute» должно быть принято.',
    'accepted_if'          => 'Поле «:attribute» должно быть принято, когда :other равно :value.',
    'active_url'           => 'Поле «:attribute» должно содержать действительный URL.',
    'after'                => 'Поле «:attribute» должно содержать дату после :date.',
    'after_or_equal'       => 'Поле «:attribute» должно содержать дату не раньше :date.',
    'alpha'                => 'Поле «:attribute» может содержать только буквы.',
    'alpha_dash'           => 'Поле «:attribute» может содержать буквы, цифры, дефисы и подчёркивания.',
    'alpha_num'            => 'Поле «:attribute» может содержать только буквы и цифры.',
    'array'                => 'Поле «:attribute» должно быть массивом.',
    'before'               => 'Поле «:attribute» должно содержать дату до :date.',
    'before_or_equal'      => 'Поле «:attribute» должно содержать дату не позже :date.',
    'between'              => [
        'array'   => 'Поле «:attribute» должно содержать от :min до :max элементов.',
        'file'    => 'Размер файла «:attribute» должен быть от :min до :max КБ.',
        'numeric' => 'Поле «:attribute» должно быть от :min до :max.',
        'string'  => 'Поле «:attribute» должно содержать от :min до :max символов.',
    ],
    'boolean'              => 'Поле «:attribute» должно быть логическим значением (да/нет).',
    'confirmed'            => 'Подтверждение поля «:attribute» не совпадает.',
    'current_password'     => 'Указан неверный текущий пароль.',
    'date'                 => 'Поле «:attribute» должно содержать действительную дату.',
    'date_equals'          => 'Поле «:attribute» должно содержать дату, равную :date.',
    'date_format'          => 'Поле «:attribute» должно соответствовать формату :format.',
    'decimal'              => 'Поле «:attribute» должно содержать :decimal знаков после запятой.',
    'declined'             => 'Поле «:attribute» должно быть отклонено.',
    'declined_if'          => 'Поле «:attribute» должно быть отклонено, когда :other равно :value.',
    'different'            => 'Поля «:attribute» и :other должны различаться.',
    'digits'               => 'Поле «:attribute» должно содержать :digits цифр.',
    'digits_between'       => 'Поле «:attribute» должно содержать от :min до :max цифр.',
    'dimensions'           => 'Поле «:attribute» имеет недопустимые размеры изображения.',
    'distinct'             => 'Поле «:attribute» содержит повторяющиеся значения.',
    'doesnt_end_with'      => 'Поле «:attribute» не должно заканчиваться одним из следующих значений: :values.',
    'doesnt_start_with'    => 'Поле «:attribute» не должно начинаться с одного из следующих значений: :values.',
    'email'                => 'Поле «:attribute» должно содержать корректный email.',
    'ends_with'            => 'Поле «:attribute» должно заканчиваться одним из следующих значений: :values.',
    'enum'                 => 'Поле «:attribute» содержит недопустимое значение.',
    'exists'               => 'Указанное значение поля «:attribute» не существует.',
    'extensions'           => 'Поле «:attribute» должно иметь одно из следующих расширений: :values.',
    'file'                 => 'Поле «:attribute» должно быть файлом.',
    'filled'               => 'Поле «:attribute» обязательно для заполнения.',
    'gt'                   => [
        'array'   => 'Поле «:attribute» должно содержать более :value элементов.',
        'file'    => 'Размер файла «:attribute» должен быть более :value КБ.',
        'numeric' => 'Поле «:attribute» должно быть больше :value.',
        'string'  => 'Поле «:attribute» должно содержать более :value символов.',
    ],
    'gte'                  => [
        'array'   => 'Поле «:attribute» должно содержать :value или более элементов.',
        'file'    => 'Размер файла «:attribute» должен быть от :value КБ.',
        'numeric' => 'Поле «:attribute» должно быть не меньше :value.',
        'string'  => 'Поле «:attribute» должно содержать от :value символов.',
    ],
    'hex_color'            => 'Поле «:attribute» должно содержать корректный HEX-цвет.',
    'image'                => 'Поле «:attribute» должно быть изображением.',
    'in'                   => 'Указано недопустимое значение поля «:attribute».',
    'in_array'             => 'Поле «:attribute» отсутствует в :other.',
    'integer'              => 'Поле «:attribute» должно быть целым числом.',
    'ip'                   => 'Поле «:attribute» должно быть корректным IP-адресом.',
    'ipv4'                 => 'Поле «:attribute» должно быть корректным IPv4-адресом.',
    'ipv6'                 => 'Поле «:attribute» должно быть корректным IPv6-адресом.',
    'json'                 => 'Поле «:attribute» должно быть корректной JSON-строкой.',
    'list'                 => 'Поле «:attribute» должно быть списком.',
    'lowercase'            => 'Поле «:attribute» должно быть в нижнем регистре.',
    'lt'                   => [
        'array'   => 'Поле «:attribute» должно содержать менее :value элементов.',
        'file'    => 'Размер файла «:attribute» должен быть менее :value КБ.',
        'numeric' => 'Поле «:attribute» должно быть меньше :value.',
        'string'  => 'Поле «:attribute» должно содержать менее :value символов.',
    ],
    'lte'                  => [
        'array'   => 'Поле «:attribute» должно содержать не более :value элементов.',
        'file'    => 'Размер файла «:attribute» должен быть до :value КБ.',
        'numeric' => 'Поле «:attribute» должно быть не больше :value.',
        'string'  => 'Поле «:attribute» должно содержать до :value символов.',
    ],
    'mac_address'          => 'Поле «:attribute» должно быть корректным MAC-адресом.',
    'max'                  => [
        'array'   => 'Поле «:attribute» должно содержать не более :max элементов.',
        'file'    => 'Размер файла «:attribute» не должен превышать :max КБ.',
        'numeric' => 'Поле «:attribute» не может быть больше :max.',
        'string'  => 'Поле «:attribute» должно содержать не более :max символов.',
    ],
    'max_digits'           => 'Поле «:attribute» должно содержать не более :max цифр.',
    'mimes'                => 'Поле «:attribute» должно быть файлом одного из типов: :values.',
    'mimetypes'            => 'Поле «:attribute» должно быть файлом одного из типов: :values.',
    'min'                  => [
        'array'   => 'Поле «:attribute» должно содержать не менее :min элементов.',
        'file'    => 'Размер файла «:attribute» должен быть не менее :min КБ.',
        'numeric' => 'Поле «:attribute» не может быть меньше :min.',
        'string'  => 'Поле «:attribute» должно содержать не менее :min символов.',
    ],
    'min_digits'           => 'Поле «:attribute» должно содержать не менее :min цифр.',
    'missing'              => 'Поле «:attribute» должно отсутствовать.',
    'missing_if'           => 'Поле «:attribute» должно отсутствовать, когда :other равно :value.',
    'missing_unless'       => 'Поле «:attribute» должно отсутствовать, если :other не равно :value.',
    'missing_with'         => 'Поле «:attribute» должно отсутствовать, когда указано :values.',
    'missing_with_all'     => 'Поле «:attribute» должно отсутствовать, когда указаны :values.',
    'multiple_of'          => 'Поле «:attribute» должно быть кратно :value.',
    'not_in'               => 'Указано недопустимое значение поля «:attribute».',
    'not_regex'            => 'Поле «:attribute» имеет недопустимый формат.',
    'numeric'              => 'Поле «:attribute» должно содержать число.',
    'password'             => [
        'letters'        => 'Поле «:attribute» должно содержать хотя бы одну букву.',
        'mixed'          => 'Поле «:attribute» должно содержать буквы в верхнем и нижнем регистре.',
        'numbers'        => 'Поле «:attribute» должно содержать хотя бы одну цифру.',
        'symbols'        => 'Поле «:attribute» должно содержать хотя бы один спецсимвол.',
        'uncompromised'  => 'Этот пароль скомпрометирован в утечках. Выберите другой.',
    ],
    'present'              => 'Поле «:attribute» должно присутствовать.',
    'present_if'           => 'Поле «:attribute» должно присутствовать, когда :other равно :value.',
    'present_unless'       => 'Поле «:attribute» должно присутствовать, если :other не равно :value.',
    'present_with'         => 'Поле «:attribute» должно присутствовать, когда указано :values.',
    'present_with_all'     => 'Поле «:attribute» должно присутствовать, когда указаны :values.',
    'prohibited'           => 'Поле «:attribute» запрещено.',
    'prohibited_if'        => 'Поле «:attribute» запрещено, когда :other равно :value.',
    'prohibited_unless'    => 'Поле «:attribute» запрещено, если :other не из :values.',
    'prohibits'            => 'Поле «:attribute» запрещает наличие :other.',
    'regex'                => 'Поле «:attribute» имеет недопустимый формат.',
    'required'             => 'Поле «:attribute» обязательно для заполнения.',
    'required_array_keys'  => 'Поле «:attribute» должно содержать ключи: :values.',
    'required_if'          => 'Поле «:attribute» обязательно, когда :other равно :value.',
    'required_if_accepted' => 'Поле «:attribute» обязательно, когда :other принято.',
    'required_unless'      => 'Поле «:attribute» обязательно, если :other не из :values.',
    'required_with'        => 'Поле «:attribute» обязательно, когда указано :values.',
    'required_with_all'    => 'Поле «:attribute» обязательно, когда указаны :values.',
    'required_without'     => 'Поле «:attribute» обязательно, когда не указано :values.',
    'required_without_all' => 'Поле «:attribute» обязательно, когда не указаны ни одно из :values.',
    'same'                 => 'Поля «:attribute» и :other должны совпадать.',
    'size'                 => [
        'array'   => 'Поле «:attribute» должно содержать :size элементов.',
        'file'    => 'Размер файла «:attribute» должен быть :size КБ.',
        'numeric' => 'Поле «:attribute» должно быть равно :size.',
        'string'  => 'Поле «:attribute» должно содержать :size символов.',
    ],
    'starts_with'          => 'Поле «:attribute» должно начинаться с одного из следующих значений: :values.',
    'string'               => 'Поле «:attribute» должно быть строкой.',
    'timezone'             => 'Поле «:attribute» должно быть корректной временной зоной.',
    'unique'               => 'Указанное значение поля «:attribute» уже занято.',
    'uploaded'             => 'Не удалось загрузить файл «:attribute».',
    'uppercase'            => 'Поле «:attribute» должно быть в верхнем регистре.',
    'url'                  => 'Поле «:attribute» должно содержать корректный URL.',
    'ulid'                 => 'Поле «:attribute» должно быть корректным ULID.',
    'uuid'                 => 'Поле «:attribute» должно быть корректным UUID.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'email'                 => 'email',
        'password'              => 'пароль',
        'password_confirmation' => 'подтверждение пароля',
        'full_name'             => 'ФИО',
        'phone'                 => 'телефон',
        'address'               => 'адрес',
        'birthday'              => 'дата рождения',
        'gender'                => 'пол',
        'name'                  => 'название',
        'title'                 => 'заголовок',
        'subject'               => 'тема',
        'message'               => 'сообщение',
        'comment'               => 'комментарий',
        'rating'                => 'оценка',
        'text'                  => 'текст',
        'tariff'                => 'тариф',
        'price'                 => 'цена',
        'sku'                   => 'артикул',
        'brand'                 => 'бренд',
        'description'           => 'описание',
        'stock'                 => 'остаток',
        'category_id'           => 'категория',
        'subcategory_id'        => 'подкатегория',
        'image'                 => 'изображение',
        'photos'                => 'фотографии',
        'is_published'          => 'статус публикации',
        'is_active'             => 'активность',
        'starts_at'             => 'дата начала',
        'ends_at'               => 'дата окончания',
        'discount_percent'      => 'процент скидки',
        'discount_fixed'        => 'фиксированная скидка',
        'preferred_time'        => 'удобное время',
        'rejection_reason'      => 'причина отклонения',
        'role'                  => 'роль',
        'status'                => 'статус',
        'meta_title'            => 'мета-заголовок',
        'meta_description'      => 'мета-описание',
        'body'                  => 'текст',
        'q'                     => 'поисковый запрос',
        'tariff'                => 'тариф',
    ],

];
