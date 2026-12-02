package br.com.barbearia.adapters.google;

import br.com.barbearia.application.BarbeariaProperties;
import br.com.barbearia.application.PerfilProperties;
import br.com.barbearia.application.ReputacaoGoogle;
import com.fasterxml.jackson.databind.JsonNode;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.stereotype.Component;
import org.springframework.util.StringUtils;
import org.springframework.web.client.RestClient;

import java.time.Clock;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.List;
import java.util.Optional;

/**
 * Busca nota e quantidade de avaliações da barbearia na Places API (New) - Place Details.
 * Docs: https://developers.google.com/maps/documentation/places/web-service/place-details
 * <p>
 * Os termos do Google só permitem guardar o Place ID; nota e avaliações são consultadas a cada exibição
 * e mostradas com a atribuição "Google" e o nome de cada autor.
 */
@Component
public class GooglePlacesReputacao implements ReputacaoGoogle {

    private static final Logger log = LoggerFactory.getLogger(GooglePlacesReputacao.class);

    private final GooglePlacesProperties props;
    private final PerfilProperties perfil;
    private final Clock clock;
    private final java.time.ZoneId fuso;
    private final RestClient http;

    private LocalDate diaDoContador;
    private int consultasHoje;

    public GooglePlacesReputacao(GooglePlacesProperties props, PerfilProperties perfil, BarbeariaProperties barbearia,
                                 Clock clock, RestClient.Builder builder) {
        this.props = props;
        this.perfil = perfil;
        this.clock = clock;
        this.fuso = barbearia.fusoHorario();
        this.http = builder.baseUrl(props.baseUrl()).build();
    }

    @Override
    public Optional<NotaGoogle> buscar() {
        if (!StringUtils.hasText(props.apiKey()) || !perfil.temGooglePlaceId() || !reservarConsulta()) {
            return Optional.empty();
        }
        String campos = "rating,userRatingCount,googleMapsUri" + (props.incluirComentarios() ? ",reviews" : "");
        try {
            JsonNode r = http.get()
                    .uri(u -> u.path("/v1/places/{id}").queryParam("languageCode", "pt-BR").build(perfil.googlePlaceId()))
                    .header("X-Goog-Api-Key", props.apiKey())
                    .header("X-Goog-FieldMask", campos)
                    .retrieve()
                    .body(JsonNode.class);
            if (r == null || !r.hasNonNull("rating")) {
                return Optional.empty();
            }
            List<AvaliacaoGoogle> lista = new ArrayList<>();
            for (JsonNode rv : r.path("reviews")) {
                JsonNode autor = rv.path("authorAttribution");
                lista.add(new AvaliacaoGoogle(
                        autor.path("displayName").asText("Usuário do Google"),
                        textoOuNulo(autor.path("uri")),
                        rv.path("rating").asInt(),
                        textoOuNulo(rv.path("text").path("text")),
                        textoOuNulo(rv.path("relativePublishTimeDescription"))));
            }
            return Optional.of(new NotaGoogle(r.path("rating").asDouble(), r.path("userRatingCount").asInt(),
                    textoOuNulo(r.path("googleMapsUri")), lista));
        } catch (RuntimeException e) {
            log.warn("Não foi possível consultar a nota no Google: {}", e.getMessage());
            return Optional.empty();
        }
    }

    /** Conta a consulta no limite diário; falso quando a cota do dia acabou. */
    private synchronized boolean reservarConsulta() {
        LocalDate hoje = LocalDate.ofInstant(clock.instant(), fuso);
        if (!hoje.equals(diaDoContador)) {
            diaDoContador = hoje;
            consultasHoje = 0;
        }
        if (consultasHoje >= props.limiteDiario()) {
            return false;
        }
        consultasHoje++;
        return true;
    }

    private static String textoOuNulo(JsonNode n) {
        return n.isMissingNode() || n.isNull() || n.asText().isBlank() ? null : n.asText();
    }
}
