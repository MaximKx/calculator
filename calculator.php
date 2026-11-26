<?php

$numberSystems = [
    'bin' => [
        'name' => 'Двоичная',
        'symbols' => '01'
    ],
    'oct' => [
        'name' => 'Восьмеричная',
        'symbols' => '01234567'
    ],
    'dec' => [
        'name' => 'Десятичная',
        'symbols' => '0123456789'
    ],
    'hex' => [
        'name' => 'Шестнадцатеричная',
        'symbols' => '0123456789ABCDEF'
    ],
    'custom' => [
        'name' => 'Кастомная',
        'symbols' => '10z'
    ]
];


function validateNumber(string $value, string $symbols): bool
{
    if ($value === '' || $value === '-') {
        return false;
    }
    $start = $value[0] === '-' ? 1 : 0;

    for ($i = $start; $i < strlen($value); $i++) {
        $char = $value[$i];

        if (strpos($symbols, $char) === false) {
            return false;
        }
    }

    return true;
}


function toDecimal(string $value, string $symbols): int
{
    $base = strlen($symbols);
    $negative = $value[0] === '-';
    $start = $negative ? 1 : 0; //флаг на отрицательное число

    $result = 0;

    for ($i = $start; $i < strlen($value); $i++) {
        $char = $value[$i];

        $digit = strpos($symbols, $char);

        $power = strlen($value) - $i - 1;//степень основания для текущего разряда

        $result += $digit * ($base ** $power);
    }

    return $negative ? -$result : $result;
}


function fromDecimal(int $number, string $symbols): string
{
    $base = strlen($symbols);
    $negative = $number < 0;
    $number = abs($number);

    if ($number === 0) {
        return $symbols[0]; //произвольный алфавит системы счисления
    }

    $remainders = [];

    while ($number > 0) {
        $remainders[] = $number % $base;
        $number = intdiv($number, $base);
    }

    $remainders = array_reverse($remainders);

    $result = '';

    //заменяем значения разрядов символами алфавита
    foreach ($remainders as $remainder) {
        $result .= $symbols[$remainder];
    }

    return $negative ? '-' . $result : $result;
}




$input1 = $_POST['input1'] ?? '';
$input2 = $_POST['input2'] ?? '';
$result = $_POST['result'] ?? '';
$base = $_POST['base'] ?? 'dec';



if (!is_string($base) || !isset($numberSystems[$base])) {
    $base = 'dec';
}

$symbols = $numberSystems[$base]['symbols'];



$operation = null;

if (isset($_POST['plus'])) {
    $operation = '+';
} elseif (isset($_POST['minus'])) {
    $operation = '-';
} elseif (isset($_POST['mul'])) {
    $operation = '*';
} elseif (isset($_POST['div'])) {
    $operation = '/';
}



$errors = [];

if ($operation !== null) {

//операнды для того, чтобы чиститить поля 
$operand1 = $input1;
$operand2 = $input2;
$useResult = false;//используем его если одно из полей пустое

//если заполнен только input1 и есть предыдущий result
if ($input1 !== '' && $input2 === '' && $result !== '') {
    $operand1 = $result;
    $operand2 = $input1;
    $useResult = true;
}

//если заполнен только input2 и есть предыдущий result
if ($input2 !== '' && $input1 === '' && $result !== '') {
    $operand1 = $result;
    $operand2 = $input2;
    $useResult = true;
}

//достаточно ли данных?
if ($operand1 === '' || $operand2 === '') {
    $errors[] = 'please, set input data';
}

if ($input1 !== '' && !validateNumber($input1, $symbols)) {
    $errors[] = 'incorrect value in input1';
}

if ($input2 !== '' && !validateNumber($input2, $symbols)) {
    $errors[] = 'incorrect value in input2';
}

if ($useResult && !validateNumber($result, $symbols)) {//если используем result, проверим его
    $errors[] = 'incorrect value in result';
}

//все вычисления при отсутствии ошибок
    if ($errors === []) {

        $number1 = toDecimal($operand1, $symbols);
        $number2 = toDecimal($operand2, $symbols);

        $decimalResult = null;

        switch ($operation) {
            case '+':
                $decimalResult = $number1 + $number2;
                break;//из-за особенности switch приходтся делать break, потому что после первого подходящего case он будет делать все сверху вниз далее

            case '-':
                $decimalResult = $number1 - $number2;
                break;

            case '*':
                $decimalResult = $number1 * $number2;
                break;

            case '/':
                if ($number2 === 0) {
                    $errors[] = 'division by zero';
                } else {
                    $decimalResult = intdiv($number1, $number2);
                }
                break;
        }


        //если вычисление удачное
        if ($errors === [] && $decimalResult !== null) {
            $result = fromDecimal($decimalResult, $symbols);


            $input1 = '';
            $input2 = '';
        }
    }
}

//формируем список систем счисления
$options = '';

foreach ($numberSystems as $key => $system) {
    $selected = $base === $key ? 'selected' : '';

    $options .= '<option value="' . $key . '" '
        . $selected . '>'
        . $system['name']
        . '</option>';
}

//формируем список ошибок
$errorsHtml = '<ul id="errors">';

foreach ($errors as $error) {
    $errorsHtml .= '<li>'
        . htmlspecialchars($error, ENT_QUOTES, 'UTF-8')
        . '</li>';
}

$errorsHtml .= '</ul>';


$safeInput1 = htmlspecialchars($input1, ENT_QUOTES, 'UTF-8');
$safeInput2 = htmlspecialchars($input2, ENT_QUOTES, 'UTF-8');
$safeResult = htmlspecialchars($result, ENT_QUOTES, 'UTF-8');


$html = '<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Калькулятор</title>
    <link rel="stylesheet" href="design/bulma.min.css">
</head>

<body class="has-background-light">

    <section class="section">
        <div class="container">
            <div class="columns is-centered">
                <div class="column is-12 is-8-desktop is-6-widescreen">

                    <div class="box">

                        <h3 class="title is-4 has-text-centered mb-5">
                            Калькулятор
                        </h3>

                        <form method="post">

                            <div class="field mb-4">
                                <label for="base" class="label">
                                    Система счисления
                                </label>
                                <div class="control">
                                    <div class="select is-fullwidth">
                                        <select name="base" id="base">
                                            ' . $options . '
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="columns is-mobile mb-4">
                                <div class="column">
                                    <div class="field">
                                        <label for="input1" class="label">
                                            Первое число
                                        </label>
                                        <div class="control">
                                            <input
                                                type="text"
                                                class="input"
                                                name="input1"
                                                id="input1"
                                                value="' . $safeInput1 . '"
                                                placeholder="Первое число"
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div class="column">
                                    <div class="field">
                                        <label for="input2" class="label">
                                            Второе число
                                        </label>
                                        <div class="control">
                                            <input
                                                type="text"
                                                class="input"
                                                name="input2"
                                                id="input2"
                                                value="' . $safeInput2 . '"
                                                placeholder="Второе число"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="columns is-mobile is-gapless mb-4">
                                <div class="column">
                                    <input type="submit" class="button is-primary is-fullwidth" id="plus" name="plus" value="+">
                                </div>
                                <div class="column">
                                    <input type="submit" class="button is-primary is-fullwidth" id="minus" name="minus" value="-">
                                </div>
                                <div class="column">
                                    <input type="submit" class="button is-primary is-fullwidth" id="mul" name="mul" value="*">
                                </div>
                                <div class="column">
                                    <input type="submit" class="button is-primary is-fullwidth" id="div" name="div" value="/">
                                </div>
                            </div>

                            <div class="field mb-4">
                                <label for="result" class="label">
                                    Результат
                                </label>
                                <div class="control">
                                    <input
                                        type="text"
                                        class="input"
                                        name="result"
                                        id="result"
                                        value="' . $safeResult . '"
                                        readonly
                                    >
                                </div>
                            </div>

                            <div class="has-text-danger mt-3">
                                ' . $errorsHtml . '
                            </div>

                        </form>

                    </div>

                </div>
            </div>
        </div>
    </section>

</body>
</html>';


echo $html;
