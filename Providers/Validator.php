<?php

namespace App\Providers;

/**
 * Validation des données d'un formulaire avant leur enregistrement.
 * Les règles s'enchaînent pour chaque champ.
 * Chaque champ garde seulement sa première erreur.
 */
class Validator
{
    /** Données reçues du formulaire. */
    private array $donnees;

    /** Erreurs trouvées */
    private array $erreurs = [];

    /* Champ en cours de validation */
    private string $champ = '';
    private string $libelle = '';
    private mixed $valeur = null;

    public function __construct(array $donnees)
    {
        $this->donnees = $donnees;
    }

    /**
     * Choisit le champ à valider.
     */
    public function champ(string $nom, string $libelle): self
    {
        $this->champ = $nom;
        $this->libelle = $libelle;

        $valeur = $this->donnees[$nom] ?? '';
        $this->valeur = is_string($valeur) ? trim($valeur) : $valeur;

        return $this;
    }

    /* ------------------------------------------------------------
       Règles
      ------------------------------------------------------------ */

    /**
     * Le champ doit être rempli.
     */
    public function requis(?string $message = null): self
    {
        if ($this->peutVerifier(false) && $this->estVide()) {
            $this->ajouterErreur($message ?? $this->libelle . ' est obligatoire.');
        }

        return $this;
    }

    /**
     * Le texte doit contenir au plus $longueur caractères.
     */
    public function max(int $longueur): self
    {
        if ($this->peutVerifier() && mb_strlen((string) $this->valeur) > $longueur) {
            $this->ajouterErreur($this->libelle . " doit contenir $longueur caractères ou moins.");
        }

        return $this;
    }

    /**
     * La valeur doit être un nombre entier.
     */
    public function entier(): self
    {
        if ($this->peutVerifier() && filter_var($this->valeur, FILTER_VALIDATE_INT) === false) {
            $this->ajouterErreur($this->libelle . ' doit être un nombre entier.');
        }

        return $this;
    }

    /**
     * La valeur doit être un nombre, avec un point ou une virgule.
     */
    public function nombre(): self
    {
        if ($this->peutVerifier() && !is_numeric(str_replace(',', '.', (string) $this->valeur))) {
            $this->ajouterErreur($this->libelle . ' doit être un nombre, par exemple 12,95.');
        }

        return $this;
    }

    /**
     * La valeur numérique doit être comprise entre $minimum et $maximum.
     */
    public function entre(float $minimum, float $maximum): self
    {
        if (!$this->peutVerifier()) {
            return $this;
        }

        $nombre = (float) str_replace(',', '.', (string) $this->valeur);

        if ($nombre < $minimum || $nombre > $maximum) {
            $this->ajouterErreur(
                $this->libelle . ' doit être entre ' . self::formaterNombre($minimum)
                . ' et ' . self::formaterNombre($maximum) . '.'
            );
        }

        return $this;
    }

    /**
     * La valeur doit être une adresse Web complète.
     */
    public function url(): self
    {
        if ($this->peutVerifier() && filter_var($this->valeur, FILTER_VALIDATE_URL) === false) {
            $this->ajouterErreur($this->libelle . ' doit être une adresse complète, par exemple https://www.exemple.com.');
        }

        return $this;
    }

    /**
     * Le texte doit contenir au moins $longueur caractères.
     */
    public function min(int $longueur): self
    {
        if ($this->peutVerifier() && mb_strlen((string) $this->valeur) < $longueur) {
            $this->ajouterErreur($this->libelle . " doit contenir au moins $longueur caractères.");
        }

        return $this;
    }

    /**
     * La valeur doit être une adresse électronique valide.
     */
    public function courriel(): self
    {
        if ($this->peutVerifier() && filter_var($this->valeur, FILTER_VALIDATE_EMAIL) === false) {
            $this->ajouterErreur($this->libelle . ' doit être une adresse valide, par exemple nom@domaine.ca.');
        }

        return $this;
    }

    /**
     * La valeur doit être identique à celle d'un autre champ.
     */
    public function identique(string $autreChamp, string $message): self
    {
        if ($this->peutVerifier(false) && $this->valeur !== trim((string) ($this->donnees[$autreChamp] ?? ""))) {
            $this->ajouterErreur($message);
        }

        return $this;
    }

    /**
     * La valeur doit être une date réelle (AAAA-MM-JJ) qui n'est pas dans le futur.
     */
    public function datePassee(): self
    {
        if (!$this->peutVerifier()) {
            return $this;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $this->valeur);

        if ($date === false || $date->format('Y-m-d') !== $this->valeur) {
            $this->ajouterErreur($this->libelle . ' doit être une date valide.');
        } elseif ($date > new \DateTimeImmutable('today')) {
            $this->ajouterErreur($this->libelle . ' ne peut pas être dans le futur.');
        }

        return $this;
    }

    /**
     * La valeur doit être un code postal canadien (ex. : H1X 2Y3).
     */
    public function codePostal(): self
    {
        if ($this->peutVerifier() && !preg_match('/^[A-Za-z]\d[A-Za-z] ?\d[A-Za-z]\d$/', (string) $this->valeur)) {
            $this->ajouterErreur($this->libelle . ' doit avoir le format A1A 1A1.');
        }

        return $this;
    }

    /**
     * La valeur doit être un numéro de téléphone à 10 chiffres (espaces, tirets et parenthèses permis).
     */
    public function telephone(): self
    {
        if ($this->peutVerifier() && strlen(preg_replace('/\D/', '', (string) $this->valeur)) !== 10) {
            $this->ajouterErreur($this->libelle . ' doit contenir 10 chiffres, par exemple 514 555-1234.');
        }

        return $this;
    }

    /**
     * Règle propre au projet : $test reçoit la valeur et retourne true si elle est valide.
     */
    public function regle(callable $test, string $message): self
    {
        if ($this->peutVerifier() && !$test($this->valeur)) {
            $this->ajouterErreur($message);
        }

        return $this;
    }

    /* ------------------------------------------------------------
       Résultat
      ------------------------------------------------------------ */

    public function erreurs(): array
    {
        return $this->erreurs;
    }

    public function estValide(): bool
    {
        return empty($this->erreurs);
    }

    /* ------------------------------------------------------------
       Outils internes
      ------------------------------------------------------------ */

    /**
     * Une règle s'applique seulement si le champ n'a pas déjà une erreur.
     */
    private function peutVerifier(bool $ignorerSiVide = true): bool
    {
        if (isset($this->erreurs[$this->champ])) {
            return false;
        }

        return !($ignorerSiVide && $this->estVide());
    }

    private function estVide(): bool
    {
        return $this->valeur === null || $this->valeur === '' || $this->valeur === [];
    }

    private function ajouterErreur(string $message): void
    {
        $this->erreurs[$this->champ] = $message;
    }

    private static function formaterNombre(float $nombre): string
    {
        if ($nombre == (int) $nombre) {
            return (string) (int) $nombre;
        }

        return number_format($nombre, 2, ',', "\u{00A0}");
    }
}
