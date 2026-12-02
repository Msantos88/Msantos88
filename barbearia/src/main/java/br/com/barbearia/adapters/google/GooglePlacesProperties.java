package br.com.barbearia.adapters.google;

import org.springframework.boot.context.properties.ConfigurationProperties;
import org.springframework.boot.context.properties.bind.DefaultValue;

/**
 * Places API (New) do Google, usada só para exibir a nota da barbearia.
 * Sem {@code apiKey} a integração fica desligada e o site mostra apenas o link "Avaliar no Google".
 */
@ConfigurationProperties(prefix = "google.places")
public record GooglePlacesProperties(
        @DefaultValue("https://places.googleapis.com") String baseUrl,
        String apiKey,
        /**
         * Máximo de consultas ao Google por dia. Os termos do Google não permitem guardar a nota no banco,
         * então cada visita consulta de novo: este limite impede que um pico de acessos gere cobrança.
         * 30/dia fica dentro da cota gratuita mensal (cerca de 1.000 consultas).
         */
        @DefaultValue("30") int limiteDiario,
        /** Inclui o texto de até 5 avaliações do Google (faixa de preço mais cara da API). */
        @DefaultValue("false") boolean incluirComentarios) {
}
