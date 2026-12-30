<?php

namespace App\Module\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigTest;

final class CustomTwigExtension extends AbstractExtension
{
    public function getFilters() {
        return [
            # Twig filter for html escape
            new TwigFilter ("html", function (?string $text = null) {
                return htmlspecialchars($text ?? "", ENT_NOQUOTES | ENT_SUBSTITUTE, "UTF-8");
            }),
            # Twig filter printf
            new TwigFilter ("printf", function(?string $message, array $context = []) {
                if ($message === null) {
                    return "";
                } elseif (!empty($context)) {
                    return vprintf($message, $context);
                }
                return $message;
            }, ["is_variadic" => true]),
            # Twig tranlate function
            new TwigFilter ("translate", "__", ["is_variadic" => true]),
            # Twig generate Edit button
            new TwigFilter ("btnedit", function (?string $href = null) {
                return sprintf(
                    '<a class="py-0 btn btn-link" aria-label="Edit" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Edit" href="%s"><i class="bi bi-pencil-square fs-6 text-warning" alt="Edit"></i></a>',
                    $href
                );
            }, ['pre_escape' => 'html', 'is_safe' => ['html']]),
            # Twig generate Delete button
            new TwigFilter ("btndelete", function(?string $href = null, string $item = null, bool $disabled = FALSE) {
                return sprintf(
                    '<form method="post" action="%1$s" onSubmit="%2$s"><button type="submit" class="py-0 btn btn-link" aria-label="Delete" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Delete" %3$s><i class="bi bi-trash fs-6 text-danger"></i></button></form>',
                    $href,
                    sprintf("return confirm('Did you confirm you want to delete %s?')",$item),
                    $disabled ? "disabled" : "",
                );
            }, ['pre_escape' => 'html', 'is_safe' => ['html']]),
        ];
    }

    public function getTests () {
        return [
            # Test if value is a numerical data
            new TwigTest ("numeric", function (mixed $value = null) {
                return is_numeric($value ?? "");
            }),
        ];
    }
}
