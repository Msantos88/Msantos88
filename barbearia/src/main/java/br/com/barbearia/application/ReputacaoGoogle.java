package br.com.barbearia.application;

import java.util.List;
import java.util.Optional;

/** Porta para a nota pública da barbearia no Google. */
public interface ReputacaoGoogle {

    /** Vazio quando não está configurado, a cota do dia acabou ou o Google não respondeu. */
    Optional<NotaGoogle> buscar();

    record NotaGoogle(double nota, int totalAvaliacoes, String urlGoogleMaps, List<AvaliacaoGoogle> avaliacoes) {
    }

    record AvaliacaoGoogle(String autor, String urlAutor, int nota, String texto, String quando) {
    }
}
