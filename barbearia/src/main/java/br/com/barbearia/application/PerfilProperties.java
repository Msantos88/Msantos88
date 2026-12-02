package br.com.barbearia.application;

import org.springframework.boot.context.properties.ConfigurationProperties;
import org.springframework.boot.context.properties.bind.DefaultValue;

/** Dados públicos da barbearia exibidos no site e configuração das avaliações. */
@ConfigurationProperties(prefix = "barbearia.perfil")
public record PerfilProperties(
        String endereco,
        /** WhatsApp da barbearia, só números com DDD (ex.: 11912345678). */
        String whatsapp,
        /** Usuário do Instagram, sem @. */
        String instagram,
        /** Place ID do Google da barbearia (https://developers.google.com/maps/documentation/places/web-service/place-id). */
        String googlePlaceId,
        /** Por quantos dias depois do atendimento o cliente ainda pode avaliar. */
        @DefaultValue("30") int diasParaAvaliar) {

    public boolean temGooglePlaceId() {
        return googlePlaceId != null && !googlePlaceId.isBlank();
    }

    /** Link gratuito (não usa a API paga) para a ficha da barbearia no Google Maps. */
    public String linkGoogleMaps() {
        return temGooglePlaceId()
                ? "https://www.google.com/maps/search/?api=1&query=" + encode(endereco == null ? "" : endereco)
                  + "&query_place_id=" + encode(googlePlaceId)
                : null;
    }

    /** Link gratuito que abre direto a tela "Escrever avaliação" do Google. */
    public String linkAvaliarNoGoogle() {
        return temGooglePlaceId() ? "https://search.google.com/local/writereview?placeid=" + encode(googlePlaceId) : null;
    }

    private static String encode(String s) {
        return java.net.URLEncoder.encode(s, java.nio.charset.StandardCharsets.UTF_8);
    }
}
