package br.com.barbearia.application;

import br.com.barbearia.domain.Avaliacao;
import org.springframework.data.domain.Pageable;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;

import java.util.List;
import java.util.Optional;
import java.util.UUID;

public interface AvaliacaoRepository extends JpaRepository<Avaliacao, Long> {

    Optional<Avaliacao> findByAgendamentoId(UUID agendamentoId);

    List<Avaliacao> findByOcultaFalseOrderByCriadaEmDesc(Pageable pagina);

    List<Avaliacao> findAllByOrderByCriadaEmDesc(Pageable pagina);

    /** Quantidade de avaliações visíveis por nota: linhas [nota, quantidade]. */
    @Query("select a.nota, count(a) from Avaliacao a where a.oculta = false group by a.nota")
    List<Object[]> contarPorNota();
}
