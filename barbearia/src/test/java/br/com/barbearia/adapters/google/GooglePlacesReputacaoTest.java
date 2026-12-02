package br.com.barbearia.adapters.google;

import br.com.barbearia.application.BarbeariaProperties;
import br.com.barbearia.application.PerfilProperties;
import br.com.barbearia.application.ReputacaoGoogle.NotaGoogle;
import org.junit.jupiter.api.Test;
import org.springframework.http.MediaType;
import org.springframework.test.web.client.MockRestServiceServer;
import org.springframework.web.client.RestClient;

import java.time.Clock;
import java.time.Instant;
import java.time.ZoneId;

import static org.assertj.core.api.Assertions.assertThat;
import static org.springframework.http.HttpMethod.GET;
import static org.springframework.test.web.client.ExpectedCount.once;
import static org.springframework.test.web.client.match.MockRestRequestMatchers.header;
import static org.springframework.test.web.client.match.MockRestRequestMatchers.method;
import static org.springframework.test.web.client.match.MockRestRequestMatchers.requestTo;
import static org.springframework.test.web.client.response.MockRestResponseCreators.withServerError;
import static org.springframework.test.web.client.response.MockRestResponseCreators.withSuccess;

class GooglePlacesReputacaoTest {

    private static final ZoneId SP = ZoneId.of("America/Sao_Paulo");
    private static final String URL = "https://places.googleapis.com/v1/places/ChIJabc?languageCode=pt-BR";

    private final RestClient.Builder builder = RestClient.builder();
    private final MockRestServiceServer servidor = MockRestServiceServer.bindTo(builder).build();
    private final PerfilProperties perfil = new PerfilProperties("Rua X", null, null, "ChIJabc", 30);
    private final BarbeariaProperties barbearia = new BarbeariaProperties("B", SP, 50, 30, 30, 60, 30, null, null, null);
    private final Clock clock = Clock.fixed(Instant.parse("2026-11-17T12:00:00Z"), SP);

    private GooglePlacesReputacao criar(String chave, int limite, boolean comentarios) {
        return new GooglePlacesReputacao(
                new GooglePlacesProperties("https://places.googleapis.com", chave, limite, comentarios),
                perfil, barbearia, clock, builder);
    }

    @Test
    void buscaNotaEComentariosComAtribuicao() {
        servidor.expect(requestTo(URL))
                .andExpect(method(GET))
                .andExpect(header("X-Goog-Api-Key", "chave"))
                .andExpect(header("X-Goog-FieldMask", "rating,userRatingCount,googleMapsUri,reviews"))
                .andRespond(withSuccess("""
                        {"rating": 4.8, "userRatingCount": 127, "googleMapsUri": "https://maps.google.com/?cid=1",
                         "reviews": [{"rating": 5, "relativePublishTimeDescription": "há uma semana",
                           "text": {"text": "Excelente"},
                           "authorAttribution": {"displayName": "Maria", "uri": "https://www.google.com/maps/contrib/1"}}]}
                        """, MediaType.APPLICATION_JSON));

        NotaGoogle nota = criar("chave", 30, true).buscar().orElseThrow();

        assertThat(nota.nota()).isEqualTo(4.8);
        assertThat(nota.totalAvaliacoes()).isEqualTo(127);
        assertThat(nota.urlGoogleMaps()).isEqualTo("https://maps.google.com/?cid=1");
        assertThat(nota.avaliacoes()).singleElement().satisfies(a -> {
            assertThat(a.autor()).isEqualTo("Maria");
            assertThat(a.urlAutor()).isEqualTo("https://www.google.com/maps/contrib/1");
            assertThat(a.texto()).isEqualTo("Excelente");
            assertThat(a.quando()).isEqualTo("há uma semana");
        });
    }

    @Test
    void semChaveNaoConsulta() {
        assertThat(criar("", 30, false).buscar()).isEmpty();
        servidor.verify(); // nenhuma requisição foi feita
    }

    @Test
    void respeitaLimiteDiarioEFalhaDoGoogleNaoQuebraOSite() {
        servidor.expect(once(), requestTo(URL))
                .andExpect(header("X-Goog-FieldMask", "rating,userRatingCount,googleMapsUri"))
                .andRespond(withServerError());

        GooglePlacesReputacao google = criar("chave", 1, false);
        assertThat(google.buscar()).isEmpty(); // erro do Google: o site segue sem a nota
        assertThat(google.buscar()).isEmpty(); // cota do dia esgotada: nem consulta
        servidor.verify();
    }
}
