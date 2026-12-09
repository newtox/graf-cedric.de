{
  description = "graf-cedric.de personal website";

  inputs = {
    nixpkgs.url = "github:NixOS/nixpkgs/nixos-unstable";
    flake-utils.url = "github:numtide/flake-utils";
  };

  outputs = { nixpkgs, flake-utils, ... }:
    flake-utils.lib.eachDefaultSystem (system:
      let
        pkgs = nixpkgs.legacyPackages.${system};

        php = pkgs.php85.withExtensions ({ enabled, all }: pkgs.lib.unique (enabled ++ (with all; [
          pdo_mysql
          pdo_sqlite
          intl
          zip
        ])));
      in
      {
        devShells.default = pkgs.mkShell {
          buildInputs = with pkgs; [
            php
            php.packages.composer
            nodejs_24
            vscodium
          ];
        };
      }
    );
}